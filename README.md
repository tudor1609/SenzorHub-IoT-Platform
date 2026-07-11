# SenzorHub - Edge Computing & IoT Monitoring Platform

**University Graduation Thesis Project**  
An end-to-end IoT architecture designed for environmental monitoring, featuring local data processing (edge computing) on memory-constrained microcontrollers and a centralized web dashboard for data visualization.

##Project Overview
SenzorHub bridges the gap between low-level hardware integration and high-level web backends. The project simulates real-time sensor data ingestion, processes it locally using statistical algorithms to detect anomalies, and securely transmits it to a PHP/MySQL backend using manual AT command network protocols.

##Technology Stack
* **Hardware/Edge Computing:** C/C++, Arduino, ESP8266
* **Networking:** TCP/IP, Manual HTTP POST via AT Commands
* **Backend & Web:** PHP, MySQL, HTML/CSS
* **Algorithms:** Z-Score, CUSUM (Cumulative Sum), IQR (Interquartile Range)

##Repository Structure

The project is divided into two main components:

### 1. `/hardware-edge`
Contains the C++ firmware for the microcontroller. 
* Implements mathematical models (CUSUM, Z-Score, IQR) directly on a circular memory buffer to detect anomalies locally before transmission.
* Manages the ESP8266 Wi-Fi module using raw AT commands to open TCP sockets and construct HTTP POST requests manually, ensuring full control over the network layer.

### 2. `/web-dashboard`
Contains the web platform and ingestion scripts.
* `ingest.php`: The API endpoint that receives data from the microcontroller, validates device IDs and API keys, and stores the readings in a MySQL database.
* Provides the frontend interface for real-time monitoring of sensor values and flagged anomalies.

##Key Features
* **Decoupled Architecture:** Clean separation of concerns between hardware data collection and web-based data presentation.
* **Edge Anomaly Detection:** Saves bandwidth and server processing power by calculating statistical outliers directly on the edge device.
* **Low-Level Network Control:** Bypasses heavy HTTP libraries in favor of raw socket manipulation for maximum efficiency.
