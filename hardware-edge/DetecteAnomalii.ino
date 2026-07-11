#include <SoftwareSerial.h>

SoftwareSerial esp(2, 3); 

const char* WIFI_SSID = "Connecting";
const char* WIFI_PASS = "tedi2003";
const char* HOST = "192.168.1.134"; 
const int HTTP_PORT = 80;
String PATH = "/senzor/ingest.php";

const int SENSOR_PINS[] = {A0, A1, A2, A3, A4};
const int NUM_SENSORS = 5;

const int WINDOW_SIZE = 15;
const float CUSUM_THRESHOLD = 8;  
const float K = 1.0;
const float Z_THRESHOLD = 1.2; 

float buffer[WINDOW_SIZE];
int bufCount = 0;
int bufIndex = 0;
float cusum_pos = 0;
float cusum_neg = 0;

String DEVICE_ID = "5d986125e6e903aa";
String API_KEY = "cheie_securitate_123"; 

void sendCommand(String cmd, int waitTime) {
  esp.println(cmd);
  delay(waitTime);
  while (esp.available()) {
    Serial.write(esp.read());
  }
}

void setup() {
  Serial.begin(9600);
  esp.begin(9600);
  delay(2000);
  
  Serial.println("=== Reset ESP ===");
  sendCommand("AT+RST", 2000);
  
  Serial.println("=== Mode STA ===");
  sendCommand("AT+CWMODE=1", 1000);
 
  sendCommand("AT+CWQAP", 500);                
  sendCommand("AT+CWDHCP=1,0", 800);            
  sendCommand("AT+CIPMODE=0", 500);             
  sendCommand("AT+CIPMUX=0", 500);              

  sendCommand("AT+CIPSTA=\"192.168.1.200\",\"192.168.1.1\",\"255.255.255.0\"", 1500);

  String wifiCmd = "AT+CWJAP=\"" + String(WIFI_SSID) + "\",\"" + String(WIFI_PASS) + "\"";
  Serial.println("=== Connect WiFi ===");
  sendCommand(wifiCmd, 5000);
  sendCommand("AT+CIFSR", 1000);  
}

float calcMean(float arr[], int size) {
  float s = 0;
  for (int i = 0; i < size; i++) s += arr[i];
  return s / size;
}

float calcStd(float arr[], int size, float mean) {
  float s = 0;
  for (int i = 0; i < size; i++) {
    float d = arr[i] - mean;
    s += d * d;
  }
  return sqrt(s / size);
}

float calcZ(float x, float mean, float stdDev) {
  if (stdDev == 0) return 0;
  return (x - mean) / stdDev;
}

bool updateCUSUM(float x, float mean) {
  cusum_pos = max(0.0, cusum_pos + (x - mean - K));
  cusum_neg = min(0.0, cusum_neg + (x - mean + K));
  if (cusum_pos > CUSUM_THRESHOLD || abs(cusum_neg) > CUSUM_THRESHOLD) {
    cusum_pos = 0;
    cusum_neg = 0;
    return true;
  }
  return false;
}

void calcIQR(float arr[], int size, float &q1, float &q3) {
  float sorted[WINDOW_SIZE];
  for (int i = 0; i < size; i++) sorted[i] = arr[i];
  for (int i = 0; i < size-1; i++) {
    for (int j = i+1; j < size; j++) {
      if (sorted[i] > sorted[j]) {
        float tmp = sorted[i];
        sorted[i] = sorted[j];
        sorted[j] = tmp;
      }
    }
  }
  q1 = sorted[size/4];
  q3 = sorted[(3*size)/4];
}

void sendData(int sensor_id, float value, int anomaly) {
  esp.println("AT+CIPCLOSE");
  delay(200);
  while (esp.available()) Serial.write(esp.read());

  String postData = "device_id=" + DEVICE_ID +
                    "&api_key="   + API_KEY   +
                    "&sensor_id=" + String(sensor_id) +
                    "&value="     + String(value, 2) +
                    "&anomaly="   + String(anomaly);
  int length = postData.length();

  sendCommand("AT+CIPSTART=\"TCP\",\"" + String(HOST) + "\"," + String(HTTP_PORT), 2000);

  String request =
  "POST " + PATH + " HTTP/1.1\r\n"       
  "Host: " + String(HOST) + "\r\n"
  "Content-Type: application/x-www-form-urlencoded\r\n"
  "Content-Length: " + String(length) + "\r\n"
  "Connection: close\r\n"
  "\r\n" + postData;

  sendCommand("AT+CIPSEND=" + String(request.length()), 100);
  esp.print(request);
  delay(2000);
  sendCommand("AT+CIPCLOSE", 100);
}

void loop() {

  for (int i = 0; i < NUM_SENSORS; i++) {
    int sensor_id = i + 1; 
    
    
    int raw_val = analogRead(SENSOR_PINS[i]);
    
 
    float val = (float)raw_val * (5.0 / 1023.0);
    
    buffer[bufIndex] = val;
    bufIndex = (bufIndex + 1) % WINDOW_SIZE;
    if (bufCount < WINDOW_SIZE) bufCount++;
    
    if (bufCount == WINDOW_SIZE) {
      float mean = calcMean(buffer, WINDOW_SIZE);
      float stdDev = calcStd(buffer, WINDOW_SIZE, mean);
      float z = calcZ(val, mean, stdDev);
      
      bool cusumAnomaly = updateCUSUM(val, mean);
      float q1, q3;
      calcIQR(buffer, WINDOW_SIZE, q1, q3);
      float iqr = q3 - q1;
      bool iqrAnomaly = (val < q1 - 1.2 * iqr) || (val > q3 + 1.2 * iqr);
      bool zscoreAnomaly = abs(z) > Z_THRESHOLD;
      
      int anomaly = ((zscoreAnomaly && cusumAnomaly) || 
                     (zscoreAnomaly && iqrAnomaly) || 
                     (cusumAnomaly && iqrAnomaly)) ? 1 : 0;
      
      Serial.print("Sensor "); Serial.print(sensor_id);
      Serial.print(" | Val: "); Serial.print(val);
      Serial.print(" | Anomaly: "); Serial.println(anomaly);
      
      sendData(sensor_id, val, anomaly);
    }
    delay(2000); 
  }
  
  delay(5000); 
}