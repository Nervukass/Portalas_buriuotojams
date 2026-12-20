# Vartotojų darbo aplinkos

Šis dokumentas skirtas ketvirtojo etapo funkcijų demonstravimui ir Word ataskaitos ekrano kopijoms paruošti. Visi puslapiai pasiekiami per `http://buriuotojai.local/`.

## Pradinės sąlygos

1. Importuokite `database/schema.sql` ir `database/seed_regions.sql`.
2. Naudodami XAMPP PHP komandų eilutę vykdykite `php database/seed_demo_users.php` iš projekto šakninio katalogo.
3. Demonstraciniai prisijungimai:

   | Vaidmuo | El. paštas | Slaptažodis |
   | --- | --- | --- |
   | Paprastas vartotojas | `vartotojas@buriuotojai.test` | `Buriuotojas2026!` |
   | Regatų organizatorius | `organizatorius@buriuotojai.test` | `Organizatorius2026!` |
   | Administratorius | `administratorius@buriuotojai.test` | `Administratorius2026!` |

Sėjimo scenarijus duomenų bazėje saugo tik `password_hash()` sukurtas slaptažodžių maišas. Jis taip pat paprastam demonstraciniam vartotojui parengia aktyvius nustatymus Kauno marioms.

## Svečio aplinka

### Pagrindinis puslapis – `index.php`

- Įvestis: nereikalinga; lankytojas spaudžia žemėlapio žymeklį.
- Rezultatas: penkios vietovės žemėlapyje, jų pavadinimai ir „Prognozės nėra“, jei `weather_data` neturi įrašų.
- Demonstravimas: atidarykite pradžios puslapį, parodykite vietovių skaitiklį, paspauskite Kauno marių žymeklį ir rodykite registracijos bei prisijungimo nuorodas.
- Siūlomas paveikslas: **5.1 pav. Svečiui rodomas buriavimo vietovių žemėlapis.**

### Registracija – `register.php`

- Įvestis: vardas, el. paštas, slaptažodis ir slaptažodžio patvirtinimas.
- Rezultatas: duomenys validuojami; sėkmės atveju sukuriamas `verification_token` ir pateikiama vienkartinė vietinė patvirtinimo nuoroda.
- Demonstravimas: įveskite skirtingą bandomą el. paštą, atidarykite sugeneruotą nuorodą, tada parodykite patvirtinimo rezultatą.
- Pastaba: tikras laiškas šiame etape nesiunčiamas; nuoroda pateikiama tik vietiniam demonstravimui.
- Siūlomi paveikslai: **5.2 pav. Registracijos forma.**, **5.3 pav. El. pašto patvirtinimo rezultatas.**

### Prisijungimas – `login.php`

- Įvestis: el. pašto adresas ir slaptažodis.
- Rezultatas: neteisingi duomenys rodo aiškią diagnostiką, o patvirtinta paskyra pradeda sesiją.
- Demonstravimas: pirmiausia įveskite neteisingą slaptažodį, po to prisijunkite demonstraciniu vartotoju.
- Siūlomi paveikslai: **5.4 pav. Prisijungimo forma su diagnostiniu pranešimu.**, **5.5 pav. Prisijungusio vartotojo navigacija.**

## Registruoto vartotojo aplinka

### Orų prognozės – `forecast.php`

- Įvestis: regiono pasirinkimas.
- Rezultatas: rodomi tik `weather_data` įrašai; jei jų nėra, rodoma aiški būsena „Prognozių nėra“.
- Demonstravimas: prisijunkite paprastu vartotoju, pasirinkite Kauno marias ir parodykite pranešimą apie nesukauptus tikrus duomenis.
- Siūlomas paveikslas: **5.6 pav. Prognozių peržiūros puslapis be sukauptų duomenų.**

### Vėjo nustatymai – `preferences.php`

- Įvestis: regionas, minimalus ir maksimalus vėjo stiprumas, kryptis, aktyvumo žyma.
- Rezultatas: įrašas į `user_preferences`; lentelėje rodomi vartotojo nustatymai ir redagavimo nuoroda.
- Demonstravimas: pakeiskite Kauno marių nustatymus, išsaugokite ir atidarykite „Redaguoti“.
- Siūlomi paveikslai: **5.7 pav. Vėjo nustatymų forma.**, **5.8 pav. Išsaugotų nustatymų sąrašas.**

### Ataskaitos – `reports.php`

- Įvestis: regionas, laikotarpio pradžia, laikotarpio pabaiga ir pasirinktinė demonstracinių duomenų žyma.
- Rezultatas: jei trūksta tikrų įrašų, rodomas informacinis pranešimas. Demonstraciniu režimu rodoma aiškiai pažymėta lentelė, suvestinė ir stulpelinis vėjo stiprumo grafikas.
- Demonstravimas: pasirinkite Kauno marias, pažymėkite demonstracinį režimą ir spauskite „Generuoti ataskaitą“.
- Siūlomi paveikslai: **5.9 pav. Ataskaitos parametrų forma.**, **5.10 pav. Demonstracinė ataskaita su lentele ir grafiku.**

## Regatų organizatoriaus aplinka

### Regatos – `regattas.php`

- Įvestis: pavadinimas, regionas, pradžios ir pabaigos laikas, minimalus bei maksimalus vėjo stiprumas ir pageidaujama kryptis.
- Rezultatas: organizatorius gali sukurti, redaguoti ir ištrinti tik savo regatas. Kito organizatoriaus įrašų redagavimas ar šalinimas serverio užklausose blokuojamas pagal `organizer_id`.
- Ataskaita: mygtuku „Ataskaita“ generuojama lentelė pasirinkto laikotarpio prognozės intervalams. Kiekvienai eilučiai atskirai parodoma, ar stiprumas ir kryptis atitinka regatos kriterijus.
- Laikai formoje įvedami Vilniaus laiku, duomenų bazėje ir orų užklausose saugomi bei lyginami UTC laiku.
- Demonstravimas: prisijunkite organizatoriumi, sukurkite regatą, atnaujinkite ją, sugeneruokite ataskaitą ir pabandykite tiesiogiai atidaryti kito naudotojo redagavimo ar ataskaitos adresą – turi būti atsisakyta prieiga.

## Administratoriaus aplinka

### Vartotojų sąrašas – `admin/users.php`

- Įvestis: paieškos žodis pagal vardą arba el. paštą.
- Rezultatas: lentelė su vardu, el. paštu, vaidmeniu, patvirtinimo būsena ir valdymo veiksmais.
- Demonstravimas: prisijunkite administratoriumi, įveskite „vartotojas“ į paiešką ir parodykite rastą įrašą.
- Siūlomas paveikslas: **5.11 pav. Administratoriaus vartotojų sąrašas ir paieška.**

### Vartotojo redagavimas – `admin/user_edit.php`

- Įvestis: vardas, el. paštas ir vaidmuo.
- Rezultatas: validuoti pakeitimai išsaugomi naudojant PDO paruoštą užklausą. Administratorius negali panaikinti savo administratoriaus vaidmens.
- Demonstravimas: redaguokite paprasto vartotojo vardą, išsaugokite ir parodykite sėkmės pranešimą.
- Siūlomas paveikslas: **5.12 pav. Administratoriaus vartotojo redagavimo forma.**

### Vartotojo ištrynimas – `admin/user_delete.php`

- Įvestis: patvirtinimo žyma.
- Rezultatas: tik patvirtinus ir pateikus CSRF žymą ištrinamas pasirinktas vartotojas. Savo paskyros administratorius ištrinti negali.
- Demonstravimas: naudokite papildomai užregistruotą bandomą paskyrą, atidarykite ištrynimo patvirtinimo langą ir rodykite „Atšaukti“. Nešalinkite vienintelio demonstracinio paprasto vartotojo prieš darydami kitas ekrano kopijas.
- Siūlomas paveikslas: **5.13 pav. Vartotojo ištrynimo patvirtinimo forma.**

## Saugumo demonstravimas

- Formos turi CSRF žymas; jų nėra adreso juostoje.
- Vartotojų įvedami duomenys HTML išvestyje apsaugomi `htmlspecialchars()`.
- Paprastas vartotojas, tiesiogiai atidaręs `admin/users.php`, gauna HTTP 403 atsakymą.
- API testavimo puslapis pasiekiamas tik administratoriui, nes naudoja vietinį Developer API raktą.

Siūlomas paveikslas: **5.14 pav. Administratoriaus puslapio prieigos apribojimas.**
