# OpenCart ORLEN Paczka (dawniej Paczka w Ruchu)

Moduł wysyłki dla OpenCart 3.x dostosowany do aktualnego API ORLEN Paczka.

## Co nowego
- integracja z REST API ORLEN Paczka (synchronizacja punktów),
- obsługa zwrotów operacyjnych,
- generowanie kodów nadania (bez wymuszania generowania etykiet),
- obsługa wyboru punktu/APM na mapie OP i przekazanie danych punktu do komentarza zamówienia.

## Instalacja
1. Zainstaluj rozszerzenie przez instalator OpenCart.
2. Odśwież modyfikacje OCMOD.
3. W konfiguracji metody wysyłki ORLEN Paczka ustaw:
   - adres API,
   - ID partnera,
   - klucz API,
   - adres mapy OP.
4. Zsynchronizuj listę punktów przyciskiem „odśwież”.

## API
Wykorzystywane endpointy:
- `GET /v1/points`
- `POST /v1/shipments`
- `POST /v1/returns`

> Uwaga: nazwy pól w odpowiedziach API mogą się różnić między środowiskami. Moduł mapuje najczęściej używane aliasy.

---

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="brand/husk/husk-lockup-light.svg">
  <img src="brand/husk/husk-lockup-dark.svg" alt="huSk" width="120">
</picture>

Zmiany w tym forku: **huSk** · projekt oryginalny: [IP-CAM/Packing-in-Motion-Shipping-Module-Opencart-v.3.x](https://github.com/IP-CAM/Packing-in-Motion-Shipping-Module-Opencart-v.3.x)
