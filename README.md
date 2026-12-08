# Fulfillment Demo

Mali fulfillment hub u Laravel-u: prima porudžbine iz web prodavnica, pravi pošiljke kod kurira i vraća broj za praćenje nazad u prodavnicu.

Projekat je vežba. Kurir je izmišljen (lokalni SOAP servis), a demo podaci su nasumični.

## Šta radi

- **Prijem porudžbina na tri načina**
  - Shopify i WooCommerce webhook-ovi, sa proverom HMAC potpisa
  - REST API sa API ključem
  - komanda `orders:reconcile`, koja povlači porudžbine koje webhook nije doneo
- **Slanje** preko SOAP kurira i vraćanje tracking broja u prodavnicu, preko queue-a
- **Web pregled**: dashboard, porudžbine, proizvodi, webhook pozivi sa ponovnim pokretanjem (Replay)
- **Uvoz proizvoda iz CSV-a** i dnevni CSV izveštaj

## Tehnologije

PHP 8.3+ (razvijano na 8.5), Laravel 13, MariaDB 11.8, queue, cache i sesije u bazi. Testovi rade na SQLite u memoriji.

Potrebne PHP ekstenzije: `soap`, `pdo_mysql`, `pdo_sqlite`, `mbstring`.

## Instalacija

1. Napravi bazu i korisnika (lozinku izaberi sam):

   ```sql
   CREATE DATABASE fulfillment_demo;
   CREATE USER 'fulfillment'@'localhost' IDENTIFIED BY 'tvoja-lozinka';
   GRANT ALL PRIVILEGES ON fulfillment_demo.* TO 'fulfillment'@'localhost';
   ```

2. Podesi projekat:

   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   # u .env upiši DB_PASSWORD
   php artisan migrate --seed
   ```

   Seeder pravi 3 prodavnice, 50.000 proizvoda i 200.000 porudžbina za merenje performansi, pa traje duže. Radi samo na MariaDB/MySQL.

3. Pokreni, svaku komandu u svom terminalu:

   ```bash
   php artisan serve           # aplikacija i SOAP kurir na http://127.0.0.1:8000
   php artisan queue:work      # pošiljke, webhook-ovi, uvoz proizvoda
   php artisan schedule:work   # zakazani zadaci (po želji)
   ```

### Podešavanja u `.env`

| Promenljiva | Čemu služi |
|---|---|
| `COURIER_SOAP_URL` | adresa SOAP kurira |
| `SHOPIFY_CLIENT_SECRET` | tajna za proveru potpisa Shopify webhook-a |
| `DB_QUEUE_RETRY_AFTER` | mora biti veće od najdužeg job-a (uvoz CSV-a ima timeout 600 s) |

## Web stranice

| Putanja | Sadržaj |
|---|---|
| `/` | broj porudžbina po statusu i poslednji webhook-ovi |
| `/orders` | lista sa filterima `?status=` i `?shop=` |
| `/orders/{id}` | detalji, promena statusa i slanje |
| `/products` | lista, pretraga po početku naziva i uvoz CSV-a |
| `/webhooks` | primljeni pozivi i Replay za neuspele |

## REST API

API ključ se pravi iz konzole i prikazuje samo jednom (u bazi ostaje hash):

```bash
php artisan tinker --execute 'echo App\Models\ApiClient::issue(App\Models\Shop::first(), "Moj klijent");'
```

Ključ se šalje u zaglavlju `X-Api-Key`. Klijent vidi samo porudžbine svoje prodavnice. Limit je 60 zahteva u minuti.

```bash
# lista (opciono ?status=new)
curl -H "X-Api-Key: $KEY" http://127.0.0.1:8000/api/v1/orders

# nova porudžbina
curl -X POST http://127.0.0.1:8000/api/v1/orders \
  -H "X-Api-Key: $KEY" -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"external_id":"A-1","customer_name":"Ana Anić","country":"RS","items":[{"sku":"SKU-3","quantity":2}]}'
```

| Odgovor | Značenje |
|---|---|
| `201` | porudžbina je napravljena |
| `200` | ista porudžbina već postoji (nema duplikata) |
| `401` | nema ključa ili je pogrešan |
| `422` | neispravni podaci |
| `429` | previše zahteva |

## Webhook-ovi

| Putanja | Potpis |
|---|---|
| `POST /api/webhooks/shopify` | `X-Shopify-Hmac-Sha256`, tajna je `SHOPIFY_CLIENT_SECRET` |
| `POST /api/webhooks/woocommerce` | `X-WC-Webhook-Signature`, tajna je `webhook_secret` te prodavnice |

Svaki poziv se prvo zapiše u `webhook_calls`, a obrađuje ga job. Isti `delivery_id` se obrađuje samo jednom.

## Komande

| Komanda | Šta radi | Raspored |
|---|---|---|
| `orders:reconcile [--shop=ID]` | povlači propuštene porudžbine | na 15 minuta |
| `orders:check-stale [--days=2]` | prijavljuje porudžbine koje predugo čekaju | 08:00 (Europe/Belgrade) |
| `webhooks:prune [--days=30]` | briše stare obrađene pozive | dnevno |
| `reports:export [--date=YYYY-MM-DD]` | CSV: broj porudžbina po prodavnici i statusu | 06:00 (Europe/Belgrade) |
| `products:make-csv [broj]` | pravi test CSV sa proizvodima | ručno |
| `bench:inserts [--rows=] [--indexes] [--single]` | meri brzinu upisa | ručno |

Izveštaji se snimaju u `storage/app/private/exports/`. Datum se računa po UTC-u, kao `created_at` u bazi.

`orders:reconcile` obrađuje samo Shopify i WooCommerce prodavnice koje imaju upisan `api_key`.

## Kako je organizovano

```
app/
  Services/OrderImporter.php   jedino mesto gde nastaje porudžbina
  Data/OrderData.php           isti oblik podataka za sve izvore
  Integrations/                klijenti za Shopify i WooCommerce, factory
  Couriers/, Soap/             SOAP klijent i izmišljeni SOAP server
  Jobs/                        webhook, pošiljka, tracking, uvoz CSV-a
  Console/Commands/            artisan komande
  Http/Middleware/             API ključ, provera potpisa, merenje zahteva
```

Tok porudžbine:

```
webhook / API / reconcile
        → OrderImporter
        → CreateShipment (SOAP kurir)
        → PushTrackingToShop (Shopify / WooCommerce)
```

Statusi: `new` → `picking` → `packed` → `shipped`, uz `cancelled`. Status `shipped` postavlja samo slanje. Poslata porudžbina ne menja status, a otkazana se ne šalje.

## Odluke vredne pomena

- **Idempotentnost:** jedinstveni ključevi za porudžbine i webhook pozive, `upsert` pri uvozu proizvoda.
- **Performanse:** eager loading, `withSum`/`withCount`, indeksi za česte upite, opseg datuma umesto `whereDate()`.
- **Lazy loading** je zabranjen van produkcije, pa N+1 puca odmah.
- **Uvoz CSV-a** postoji u dve verzije radi poređenja: **A** radi u web zahtevu i namerno puca na limitu od 5 s, a **B** ide preko queue-a i upisuje po 1.000 redova jednim upitom.
- Svaki odgovor ima zaglavlja `X-Response-Time` i `X-Query-Count`.

## Testovi

```bash
php artisan test
```

Testovi ne zovu spoljne servise i ne diraju razvojnu bazu.

## Ograničenja

Ovo nije spremno za produkciju:

- web stranice nemaju prijavu korisnika, pa im svako sa pristupom serveru može pristupiti;
- SOAP kurir je lažan i nema autentifikaciju;
- uvoz proizvoda ne prijavljuje neispravne redove, nego ih preskače.
