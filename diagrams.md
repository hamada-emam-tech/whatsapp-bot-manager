+----------------------+        +-------------------------+
|   + Manager          |<------>|   Driver Interface      |
|  (WhatsappManager)   |        |  (DriverInterface)      |
+----------------------+        +-------------------------+
| - drivers[]          |        | + send()                 |
| + driver(name)       |        | + normalizePayload()     |
| + createDriver()     |        | + ...                    |
+-----------^----------+        +-----------^-------------+
            |                                   |
            |                                   |
            |                     +--------------------------+
            |                     |   Driver Implementations |
            |                     +--------------------------+
            |                     | OfficialDriver           |
            |                     | UltramsgDriver          |
            +-------------------->| TextlyDriver            |
                                  | WassengerDriver         |
                                  | ...                     |
                                  +--------------------------+
