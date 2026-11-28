/*
 * SmartPark — Firmware Arduino UNO
 * ------------------------------------------------------------------
 * Peran  : membaca 10 sensor IR, menggerakkan 2 servo palang,
 *          mengirim status ke ESP8266 via SoftwareSerial 4800 baud.
 * Pustaka: Servo, SoftwareSerial
 *
 * Pin:
 *   IR slot 01..08  -> D2..D9
 *   IR gerbang IN   -> D10
 *   IR gerbang OUT  -> D11
 *   Servo IN        -> A0 (digital out)
 *   Servo OUT       -> A1 (digital out)
 *   RX (dari ESP)   -> D12
 *   TX (ke ESP)     -> D13  (WAJIB pembagi tegangan 1k/2k)
 *
 * Protokol perintah dari ESP -> Arduino (1 karakter per baris):
 *   I = buka palang masuk     i = tutup palang masuk
 *   O = buka palang keluar    o = tutup palang keluar
 *   x = Wi-Fi putus, tutup semua palang
 */

#include <Servo.h>
#include <SoftwareSerial.h>
#define RX_FROM_ESP 12
#define TX_TO_ESP   13
#define SERVO_IN    A0
#define SERVO_OUT   A1
#define USB_BAUD 9600
#define ESP_BAUD 4800
#define SENSOR_COUNT 10
#define DEBOUNCE_COUNT 3
#define READ_INTERVAL 50UL
#define SEND_INTERVAL 5000UL
#define CLOSE_DELAY 1000UL
#define SAFETY_OPEN_MS 15000UL

const uint8_t irPins[SENSOR_COUNT] = {2, 3, 4, 5, 6, 7, 8, 9, 10, 11};

SoftwareSerial espSerial(RX_FROM_ESP, TX_TO_ESP);
Servo servoIn;
Servo servoOut;

bool lastRaw[SENSOR_COUNT];
uint8_t stableCount[SENSOR_COUNT];
bool stableState[SENSOR_COUNT];

struct Barrier {
    Servo *servo;
    bool openCommand;
    bool vehicleSeen;
    unsigned long openedAt;
    unsigned long clearSince;
    enum State { TERTUTUP, TERBUKA, MENUNGGU_LEWAT } state;
};

Barrier gateIn = {&servoIn, false, false, 0, 0, Barrier::TERTUTUP};
Barrier gateOut = {&servoOut, false, false, 0, 0, Barrier::TERTUTUP};

unsigned long lastRead = 0;
unsigned long lastSend = 0;

void setup() {
    Serial.begin(USB_BAUD);
    espSerial.begin(ESP_BAUD);

    for (uint8_t i = 0; i < SENSOR_COUNT; i++) {
        pinMode(irPins[i], INPUT_PULLUP);
        lastRaw[i] = (digitalRead(irPins[i]) == LOW);
        stableState[i] = lastRaw[i];
        stableCount[i] = 1;
    }

    servoIn.attach(SERVO_IN);
    servoOut.attach(SERVO_OUT);
    servoIn.write(0);
    servoOut.write(0);

    sendStatus();
    lastSend = millis();
    Serial.println(F("SmartPark Arduino READY"));
}

void loop() {
    unsigned long now = millis();
    bool statusChanged = false;

    if (now - lastRead >= READ_INTERVAL) {
        statusChanged = readSensors();
        lastRead = now;
    }

    while (espSerial.available() > 0) {
        char cmd = (char) espSerial.read();
        applyCommand(cmd);
    }

    updateBarrier(gateIn, stableState[8]);
    updateBarrier(gateOut, stableState[9]);

    if (statusChanged || now - lastSend >= SEND_INTERVAL) {
        sendStatus();
        lastSend = now;
    }
}

/* ------------------------------------------------------------------ */
bool readSensors() {
    bool changed = false;

    for (uint8_t i = 0; i < SENSOR_COUNT; i++) {
        bool raw = (digitalRead(irPins[i]) == LOW);   // LOW = ada kendaraan

        if (raw == lastRaw[i]) {
            if (stableCount[i] < 255) stableCount[i]++;
        } else {
            lastRaw[i] = raw;
            stableCount[i] = 1;
        }

        if (stableCount[i] >= DEBOUNCE_COUNT) {
            if (stableState[i] != raw) {
                changed = true;
            }
            stableState[i] = raw;
        }
    }

    return changed;
}

/* ------------------------------------------------------------------ */
void applyCommand(char cmd) {
    switch (cmd) {
        case 'I': gateIn.openCommand = true;  break;
        case 'i': gateIn.openCommand = false; break;
        case 'O': gateOut.openCommand = true;  break;
        case 'o': gateOut.openCommand = false; break;
        case 'x':                              // Wi-Fi putus: amankan palang
            gateIn.openCommand = false;
            gateOut.openCommand = false;
            break;
        default: break;
    }
}

/* ------------------------------------------------------------------ */
void updateBarrier(Barrier &gate, bool sensorDetected) {
    unsigned long now = millis();

    if (sensorDetected && !gate.vehicleSeen) {
        gate.vehicleSeen = true;
        gate.clearSince = now;
    }

    switch (gate.state) {
        case Barrier::TERTUTUP:
            if (gate.openCommand) {
                gate.servo->write(90);            // buka
                gate.openedAt = now;
                gate.clearSince = now;
                gate.state = Barrier::TERBUKA;
            }
            break;

        case Barrier::TERBUKA:
            if (!gate.openCommand) {
                gate.state = Barrier::MENUNGGU_LEWAT;
                gate.clearSince = now;
            } else if (now - gate.openedAt > SAFETY_OPEN_MS) {
                gate.openCommand = false;          // batas aman 15 detik
            }
            break;

        case Barrier::MENUNGGU_LEWAT:
            if (sensorDetected) {
                gate.clearSince = now;             // kendaraan masih lewat
            } else if (now - gate.clearSince >= CLOSE_DELAY) {
                gate.servo->write(0);              // tutup
                gate.state = Barrier::TERTUTUP;
                gate.vehicleSeen = false;
            }
            if (now - gate.openedAt > SAFETY_OPEN_MS) {
                gate.servo->write(0);
                gate.state = Barrier::TERTUTUP;
                gate.vehicleSeen = false;
            }
            break;
    }
}

/* ------------------------------------------------------------------ */
void sendStatus() {
    espSerial.print(F("STATE"));
    for (uint8_t i = 0; i < 8; i++) {
        espSerial.print(',');
        espSerial.print(stableState[i] ? 1 : 0);
    }
    espSerial.print(',');
    espSerial.print(stableState[8] ? 1 : 0);
    espSerial.print(',');
    espSerial.print(stableState[9] ? 1 : 0);
    espSerial.println();

    // Monitoring opsional lewat USB Serial Monitor
    Serial.print(F("S"));
    for (uint8_t i = 0; i < SENSOR_COUNT; i++) {
        Serial.print(stableState[i] ? 1 : 0);
    }
    Serial.println();
}
