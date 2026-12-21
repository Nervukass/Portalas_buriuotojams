# Portalas buriuotojams

## Open-Meteo prognozių atnaujinimas

Tikros prognozės gaunamos iš oficialios [Open-Meteo Weather Forecast API](https://open-meteo.com/en/docs), o Windguru Developer API testas (`public/api_test.php`) lieka atskiras ir jo testiniai duomenys į `weather_data` nerašomi.

Esamai duomenų bazei vieną kartą po `schema.sql` ir `seed_regions.sql` importuokite:

```sql
SOURCE C:/Users/Hp/Desktop/Tinklai/Portalas_buriuotojams/database/migrations/20261207_open_meteo_forecasts.sql;
```

Esamoje duomenų bazėje po Open-Meteo migracijos taip pat įvykdykite
`database/migrations/20261220_regatta_organizer.sql`; jis pridės `organizer`
vartotojo vaidmenį ir `regattas` lentelę. Naujam diegimui šie duomenys jau yra
`database/schema.sql`.

Vėjo prognozės profilio nustatymams skirta
`database/migrations/20261221_user_profile_settings.sql`. Migracija sukuria
`user_profile_settings` lentelę su vienu įrašu kiekvienam vartotojui,
pasirinkto regiono ir 1–168 valandų prognozės periodo laukais. Lentelė yra ir
numatytoje `database/schema.sql` struktūroje.

Migracija prideda `regions.is_active`, `weather_data.wind_gusts` ir `UNIQUE(region_id, forecast_time)`; prieš sukuriant unikalumą seni dublikatai saugiai pašalinami paliekant naujausią įrašą. Naujam diegimui laukai jau yra `schema.sql`.

Rankinis atnaujinimas iš projekto šakninio katalogo:

```text
C:\xampp\php\php.exe scripts\update_forecasts.php
```

Scenarijus išveda atnaujintų regionų ir įrašytų arba atnaujintų prognozių skaičių. Pakartotinis vykdymas nedubliuoja įrašų (`INSERT ... ON DUPLICATE KEY UPDATE`). `forecast_time` ir `collected_at` saugomi UTC, o puslapiuose laikas rodomas `Europe/Vilnius` laiku. Administratorius gali atlikti tą patį veiksmą navigacijos nuoroda **Atnaujinti prognozes**; jis apsaugotas administratoriaus sesija ir CSRF žyma.

### Windows Task Scheduler

Sukurkite **Create Basic Task**, pasirinkite valandinį arba kas 3 valandų trigerį ir veiksmą **Start a program**. Laukuose įrašykite:

- **Program/script:** `C:\xampp\php\php.exe`
- **Add arguments:** `scripts\update_forecasts.php`
- **Start in:** `C:\Users\Hp\Desktop\Tinklai\Portalas_buriuotojams`

Paleiskite užduotį per **Run**, kad patikrintumėte pirmą vykdymą. Jei PHP ar projektas yra kitur, pakeiskite šiuos kelius.

Patikrai paleiskite scenarijų dukart ir vykdykite:

```sql
SELECT region_id, forecast_time, COUNT(*)
FROM weather_data
GROUP BY region_id, forecast_time
HAVING COUNT(*) > 1;
```

Užklausa neturi grąžinti eilučių. Žemėlapio žymeklyje turi būti artimiausia prognozė, vėjo stiprumas ir kryptis, temperatūra bei gūsiai; ataskaitos naudoja tik `weather_data`, o demonstracinis režimas lieka aiškiai pažymėtas.

Universitetinis PHP projektas, skirtas Lietuvos buriuotojams žemėlapyje rodyti aktualias vietoves ir ateityje jų prognozes.

Įgyvendinti trys etapai: projekto pagrindas, Lietuvos buriavimo vietovių įkėlimas į žemėlapį ir saugi Windguru Developer API testavimo aplinka. Tikras duomenų surinkimas bei el. laiškai dar nėra kuriami.

## Naudojamos technologijos

- PHP 7.2 arba naujesnė versija su `pdo_mysql` plėtiniu;
- PHP cURL plėtinys (`curl`), reikalingas saugiai HTTPS API užklausai;
- MySQL su InnoDB;
- HTML, CSS ir paprastas JavaScript;
- Leaflet 1.9.4 ir OpenStreetMap žemėlapio sluoksnis.

Projektas nenaudoja Laravel, React, Node.js ar kitų karkasų.

## Katalogų struktūra

```text
app/
  config/
    database.php             # PDO prisijungimas; nepasiekiamas iš naršyklės
    secrets.local.php        # Vietinis Windguru API raktas; ignoruojamas Git
  data/
    demo_report_data.php     # Tik ataskaitų demonstraciniai duomenys
  includes/
    auth.php                 # Sesijos, CSRF, prisijungimo ir vaidmenų tikrinimas
    layout.php               # Bendra vaidmenimis paremta navigacija
  services/
    WindguruApiClient.php    # Atskirai paliktas Windguru testavimo klientas
    OpenMeteoApiClient.php   # Tikrų Open-Meteo prognozių HTTPS klientas
    ForecastUpdateService.php # Prognozių saugojimas per PDO
database/
  schema.sql                 # Penkių lentelių struktūra ir ryšiai
  seed_regions.sql           # Penkios patikrintos buriavimo vietovės
  seed_demo_users.php        # CLI scenarijus demonstraciniams vartotojams
  migrations/20261207_open_meteo_forecasts.sql # Open-Meteo lentelių migracija
scripts/
  update_forecasts.php       # Rankinis / suplanuotas prognozių atnaujinimas
docs/
  vartotoju_aplinkos.md      # Demonstravimo ir ekrano kopijų planas
public/
  index.php                  # Viešas pradinis puslapis
  api_test.php               # Tik serverio pusėje veikiantis API testavimo puslapis
  register.php, login.php, verify.php, logout.php
  forecast.php, preferences.php, reports.php
  admin/                     # Tik administratoriui pasiekiami puslapiai
  assets/
    css/style.css
    js/map.js
README.md
```

Svarbu: Apache `DocumentRoot` turi būti nustatytas į `public/`, ne į visą projekto katalogą. Taip `app/config/database.php` nebus pasiekiamas tiesiogiai per naršyklę.

## Paleidimas

1. Įdiekite Apache, PHP 7.2+ ir MySQL. PHP konfigūracijoje įjunkite `pdo_mysql` ir `curl` plėtinius.
2. Paleiskite MySQL ir importuokite struktūrą. Prisijunkite prie MySQL kliento ir vykdykite (pakeiskite kelią, jei projektą laikote kitur):

   ```sql
   SOURCE C:/Users/Hp/Desktop/Tinklai/Portalas_buriuotojams/database/schema.sql;
   ```

   Komanda sukuria duomenų bazę `portalas_buriuotojams` ir pagrindines lenteles: `users`, `regions`, `regattas`, `weather_data`, `user_preferences`, `notifications`.

3. Pagal numatytuosius nustatymus programa jungiasi prie `127.0.0.1:3306`, duomenų bazės `portalas_buriuotojams`, naudotojo `root` be slaptažodžio. Jei Jūsų MySQL nustatymai kitokie, Apache arba sistemos aplinkoje nustatykite šiuos kintamuosius:

   ```text
   PORTAL_DB_HOST
   PORTAL_DB_PORT
   PORTAL_DB_NAME
   PORTAL_DB_USER
   PORTAL_DB_PASSWORD
   ```

   Pavyzdžiui, Apache VirtualHost konfigūracijoje galima naudoti `SetEnv PORTAL_DB_PASSWORD "Jūsų slaptažodis"`. Tikrų slaptažodžių nekelkite į viešą repozitoriją.

4. Apache virtualiojo serverio šakninį katalogą nukreipkite į projekto `public` aplanką. Pavyzdinė konfigūracijos dalis:

   ```apache
   <VirtualHost *:80>
       ServerName buriuotoju-portal.local
       DocumentRoot "C:/Users/Hp/Desktop/Tinklai/Portalas_buriuotojams/public"
       <Directory "C:/Users/Hp/Desktop/Tinklai/Portalas_buriuotojams/public">
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```

5. Perkraukite Apache ir naršyklėje atidarykite savo sukonfigūruotą adresą, pavyzdžiui, `http://buriuotoju-portal.local/`.

## Patikrinimas

1. Atidarius puslapį turi būti matomas Lietuvos Leaflet/OpenStreetMap žemėlapis.
2. Iškart po struktūros importo žemėlapio viduryje turi būti pranešimas, kad vietovių dar nėra. Tai yra numatytas rezultatas, kol neimportuotas vietovių failas.
3. Jei MySQL neveikia ar neteisingi prisijungimo duomenys, puslapis parodys aiškų pranešimą, bet neatskleis techninių prisijungimo duomenų.
4. Importavus vietovių failą, žemėlapyje turi būti penki žymekliai, o ženklelyje prie žemėlapio — `Vietovių: 5`. Paspaudus bet kurį žymeklį rodomas pavadinimas ir tekstas `Prognozės nėra.`

## Antrojo etapo vietovių importas

1. Jeigu diegiate projektą nuo pradžių, pirmiausia importuokite `database/schema.sql` pagal ankstesniame skyriuje pateiktą komandą.
2. MySQL kliente importuokite vietoves:

   ```sql
   SOURCE C:/Users/Hp/Desktop/Tinklai/Portalas_buriuotojams/database/seed_regions.sql;
   ```

   Failas saugiai pakeičia `regions.windguru_spot_id` į `NULL` leidžiantį lauką, todėl tinka ir jau pirmajame etape sukurtai duomenų bazei. Jis įrašo tik dar nesančius to paties pavadinimo regionus, todėl jo vykdymas pakartotinai nedubliuoja pradinio rinkinio.
3. Patikrinkite importą:

   ```sql
   SELECT name, latitude, longitude, windguru_spot_id
   FROM regions
   ORDER BY name;
   ```

4. Perkraukite pradinį puslapį. Žemėlapio ribos automatiškai prisitaikys prie visų iš duomenų bazės gautų vietovių.

### Įkeltos vietovės ir šaltiniai

Koordinatės saugomos WGS 84 formatu. `windguru_spot_id` visur paliktas `NULL`, nes patikimi identifikatoriai šiame etape nenustatyti.

| Vietovė | Platuma | Ilguma | Geografinis šaltinis |
| --- | ---: | ---: | --- |
| Kauno marios | 54.883330 | 24.083330 | [GeoNames, ID 598314](https://www.geonames.org/598314/kauno-marios.html) |
| Galvės ežeras | 54.661580 | 24.931740 | [GeoNames, ID 599515](https://www.geonames.org/599515/ezeras-galve.html) |
| Elektrėnų marios | 54.766670 | 24.666670 | [GeoNames, ID 599601](https://www.geonames.org/599601/elektrenu-marios.html) |
| Platelių ežeras | 56.043761 | 21.857869 | [GeoNames Lietuvos vandens telkinių paieška](https://www.geonames.org/advanced-search.html?country=LT&featureClass=H&q=) |
| Rėkyvos ežeras | 55.866694 | 23.303761 | [GeoNames Lietuvos vandens telkinių paieška](https://www.geonames.org/advanced-search.html?country=LT&featureClass=H&q=) |

Vietovės parinktos kaip realios buriavimo akvatorijos, remiantis [Lietuvos buriuotojų sąjungos istorijos medžiaga](https://lbs.lt/istorija/) ir [varžybų kalendoriumi](https://lbs.lt/wp-content/uploads/2026/04/2026-m.-Lietuvos-buriavimo-varzybu-kalendorius-9.pdf). Šaltiniai tikrinti 2026-12-07.

## Trečiojo etapo Windguru API testavimas

Windguru API naudojama tik oficialiu `https://api.windguru.cz/v1/forecast/point` HTTPS keliu. Užklausa siunčia duomenų bazėje saugomas vietovės koordinates, prašo `WINDSPD`, `WINDDIR` ir `TMP` kintamųjų bei naudoja `Authorization: Bearer` antraštę. Raktas išlieka tik PHP serveryje. Endpointo ir atsakymo struktūra tikrinama pagal [oficialų OpenAPI aprašą](https://api.windguru.cz/v1/openapi.json), o naudojimas ribojamas pagal [Windguru API sąlygas](https://www.windguru.cz/help.php?sec=apiterms).

1. Patikrinkite, kad XAMPP PHP faile `php.ini` būtų įjungtas plėtinys `extension=curl`. Po pakeitimo perkraukite Apache.
2. Vietinis raktas jau saugomas faile `app/config/secrets.local.php`. Šis failas yra už `public/` katalogo ribų ir įtrauktas į `.gitignore`. Jo neperkelkite, neįtraukite į Git ir nerodykite naršyklėje.
3. Naršyklėje atidarykite `http://buriuotojai.local/api_test.php`.
4. Pasirinkite vieną vietovę ir spauskite **„Tikrinti API“**. Tarp tos pačios naršyklės sesijos užklausų taikomas 3 sekundžių laukimas, kad nebūtų be reikalo pasiekiamas API limitas.

Sėkmės atveju puslapis parodo pirmą `forecasts` masyvo eilutę: `WINDSPD` yra vėjo stiprumas, `WINDDIR` — kryptis laipsniais, o `TMP` — temperatūra. Vienetai paimami iš `units.wind` ir `units.temp`; visas API JSON atsakymas pateikiamas apačioje tik peržiūrai. Atsakymo `meta.attribution` šaltiniai taip pat išvedami, kaip reikalauja API sąlygos.

Puslapio perspėjimas **„TESTINIAI DUOMENYS – tai nėra tikra orų prognozė.“** yra privalomas: Developer raktas skirtas tik integracijos kūrimui ir grąžina realistiškus, bet ne tikrus duomenis. Testavimo metu nėra atliekamas joks `INSERT` į `weather_data`.

Galimi saugiai pateikiami pranešimai: neteisingas raktas (401), nepakankamas planas ar vietovių limitas (403), neaprėpiama vietovė (422), užklausų limitas (429) ir laikinas API nepasiekiamumas (503). Slapti antraščių, rakto ar cURL techniniai duomenys puslapyje nerodomi.

### Dar neišspręsti klausimai

- Realioms prognozėms reikės ne Developer, o API sąlygas atitinkančio rakto ir leidimo jas rodyti portale.
- Tikrų prognozių saugojimas, periodinės užklausos ir `weather_data` pildymas šiame etape sąmoningai neįgyvendinti.
- Testavimo puslapis skirtas vietinei kūrimo aplinkai; prieš viešinant projektą reikės vartotojų autentifikacijos ir prieigos ribojimo.
- API dokumentacija ir planų limitai gali keistis, todėl prieš kitą etapą juos būtina patikrinti iš naujo.

## Ketvirtojo etapo vartotojų aplinkos

Vidinė žinučių sistema naudoja esamą `notifications` lentelę. Ji papildyta perskaitymo būsena, laiko laukais ir dubliavimosi apsaugos raktu; migracija yra `database/migrations/20261220_internal_messages.sql`. Išoriniai orų el. laiškai nesiunčiami – atitikusios prognozės sukuriamos kaip vartotojo profilio žinutės.

## El. pašto patvirtinimas

Patvirtinimo žetonai registracijos ir pakartotinio siuntimo metu generuojami kaip atsitiktiniai 32 baitų reikšmės (URL pateikiama hex forma), duomenų bazėje saugomas tik jų SHA-256 hash ir 24 valandų galiojimas. Laiškai siunčiami per SMTP.

Windows/XAMPP Apache aplinkoje reikalingus nustatymus galima pateikti sistemos aplinkos kintamaisiais arba Apache `SetEnv` konfigūracijoje:

```text
PORTAL_SMTP_HOST=smtp.example.com
PORTAL_SMTP_PORT=587
PORTAL_SMTP_USERNAME=jusu-vartotojas
PORTAL_SMTP_PASSWORD=jusu-slaptazodis
PORTAL_SMTP_FROM=noreply@example.com
```

Portui `465` naudojamas tiesioginis SSL ryšys. Kitam portui bandomas `STARTTLS`. Aplinkos kintamuosius negalima įrašyti į šaltinio kodą ar repozitoriją. Konkrečius tikrus slaptažodžius nurodykite tik vietinio serverio konfigūracijoje.

Gmail SMTP: nukopijuokite `.env.example` į `.env.local` projekto šaknyje (arba į `app/config/.env.local`) ir užpildykite Gmail adresą bei 16 simbolių Google App Password. `.env.local` įtrauktas į `.gitignore`. Gmail reikalinga 2-Step Verification ir sukurta App Password. Nenaudokite įprasto Gmail paskyros slaptažodžio.

```text
PORTAL_SMTP_HOST=smtp.gmail.com
PORTAL_SMTP_PORT=587
PORTAL_SMTP_ENCRYPTION=starttls
PORTAL_SMTP_USERNAME=jusu-gmail-pastas@gmail.com
PORTAL_SMTP_PASSWORD=xxxx xxxx xxxx xxxx
PORTAL_SMTP_FROM=jusu-gmail-pastas@gmail.com
PORTAL_SMTP_FROM_NAME=Portalas buriuotojams
```

Kai PHP paleistas per XAMPP Apache, `.env.local` nuskaitomas projekto PHP kodu. Sistema taip pat palaiko procesui ar Apache suteiktus `PORTAL_SMTP_*` aplinkos kintamuosius; esantys aplinkos kintamieji `.env.local` nepakeičiami.

Migracija [20261220_email_verification.sql](database/migrations/20261220_email_verification.sql) prideda `verification_expires_at` ir `verification_last_sent_at`, o esamus nepatvirtintus tiesiogiai saugomus žetonus konvertuoja į hash. Patvirtintų paskyrų `email_verified_at` nekeičiamas.

### Demonstracinių vartotojų sukūrimas

Pirmiausia importuokite regionus, tada projekto šakniniame kataloge vykdykite XAMPP PHP komandų eilutę:

```text
php database/seed_demo_users.php
```

Jeigu `php` nėra sistemos PATH kintamajame, naudokite savo XAMPP PHP vykdomojo failo kelią, pavyzdžiui `C:\xampp\php\php.exe database\seed_demo_users.php`.

Scenarijus yra pakartotinai vykdomas: jis nekuria pakartotinių naudotojų, o slaptažodžius į duomenų bazę įrašo tik su `password_hash()`.

| Vaidmuo | El. paštas | Slaptažodis |
| --- | --- | --- |
| Paprastas vartotojas | `vartotojas@buriuotojai.test` | `Buriuotojas2026!` |
| Regatų organizatorius | `organizatorius@buriuotojai.test` | `Organizatorius2026!` |
| Administratorius | `administratorius@buriuotojai.test` | `Administratorius2026!` |

### Puslapiai ir demonstravimas

- Svečiui: `index.php`, `register.php`, `verify.php`, `login.php`.
- Prisijungusiam vartotojui: `forecast.php`, `preferences.php`, `reports.php`.
- Administratoriui: `admin/users.php`, `admin/user_edit.php`, `admin/user_delete.php` ir `api_test.php`.

Registracijos metu sukuriama vienkartinė `verify.php?token=...` nuoroda. Kadangi el. pašto siuntimo konfigūracija šiame etape sąmoningai nekuriama, ji parodoma tik vietiniam demonstravimui. Patvirtinus adresą `verification_token` panaikinamas ir vartotojas gali prisijungti.

Ataskaitų puslapyje realūs duomenys imami tik iš `weather_data`. Jeigu jų nėra, rodoma aiški būsena. Pažymėjus demonstracinį režimą naudojami tik `app/data/demo_report_data.php` pavyzdžiai; jie pažymėti puslapyje ir niekada nerašomi į duomenų bazę. Išsamų Word ataskaitos demonstravimo ir ekrano kopijų planą rasite [vartotoju_aplinkos.md](docs/vartotoju_aplinkos.md).

## Saugumas ir dabartinės ribos

### Pirmojo administratoriaus suteikimas per phpMyAdmin

1. Užregistruokite ir patvirtinkite įprastą vartotojo paskyrą, tada phpMyAdmin atidarykite duomenų bazę `portalas_buriuotojams` ir lentelę `users`.
2. Pasirinkite to vartotojo eilutę, spauskite **Redaguoti** ir lauke `role` vietoje `user` įrašykite arba pasirinkite `admin`.
3. Išsaugokite pakeitimą ir atsijunkite bei prisijunkite iš naujo tuo pačiu bendru prisijungimo puslapiu. Navigacijoje atsiras nuoroda **Administravimas**, vedanti į `admin/users.php`.

Arba phpMyAdmin SQL skirtuke vykdykite (pakeiskite el. pašto adresą):

```sql
UPDATE users SET role = 'admin' WHERE email = 'jusu.el.pastas@example.com';
```

Registracijos forma visada kuria tik `user` vaidmenį. Administratoriaus API testavimo puslapis pasiekiamas per tą pačią administratoriaus sesiją.

- PDO užklausa į `regions` lentelę vykdoma per `prepare()` ir `execute()`.
- Kiekvienam žymekliui PHP patikrina, ar susijusių įrašų yra `weather_data` lentelėje. Jei nėra, naršyklėje rodoma `Prognozės nėra.`; jokių prognozės ar vėjo reikšmių programa nesukuria.
- Windguru raktas laikomas tik `app/config/secrets.local.php`; jis nepatenka į JavaScript, HTML ar API JSON išvestį.
- `users.password_hash` laukas skirtas tik `password_hash()` sukurtoms reikšmėms; slaptažodžių paprastu tekstu saugoti negalima.
- Autentifikacijai naudojamos PHP sesijos, visos duomenis keičiančios formos turi CSRF žymą, o administratoriaus puslapiai tikrinami serverio pusėje.
- Tikrų prognozių surinkimas, el. laiškų siuntimas ir pranešimų apdorojimas dar nekurti.
