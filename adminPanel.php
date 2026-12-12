<?php
    require_once 'db.php';
    sprawdzLogowanie();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="adminPanelStyle.css">
    <title>Admin Panel</title>
</head>
<body>
    <div id="menuGlowne">
        <h1>Panel admina Aleje news</h1>
        <button onclick="zmienWidok('dodajNewsa')">Dodaj newsa</button>
        <button onclick="zmienWidok('baza')"> Wyswietl baze </button>
        <button onclick="window.location = 'wyloguj.php'"> Wyloguj </button>
    </div>
    <div id="obszarRoboczy">
        <div id="dodajNewsa">
            <div id="formularzDodaj">
                <h1>Dodaj newsa</h1>
                <label>Rodzaj: </label>
                <select name="rodzaj">
                    <option value="zdjecie">Zdjecie</option>
                    <option value="wideo">Wideo</option>
                    <option value="pytanie_testowe">Pytanie testowe</option>
                </select><br>
                <div type="media">
                    <label>Tytuł newsa:</label>
                    <input type="text" name="tytul"><br>
                    <label>Plik:</label>
                    <input type="file" name="plik"><br>
                    <label>Opis:</label>
                    <input type="text" name="opis"><br>
                </div>
                <div type="pytanie_testowe" style="display: none;">
                    <label>Tresc pytania: </label>
                    <input type="text" name="trescPytania"><br>
                    <label>Odpowiedz A: </label>
                    <input type="text" name="odpA"><br>
                    <label>Odpowiedz B: </label>
                    <input type="text" name="odpB"><br>
                    <label>Odpowiedz C: </label>
                    <input type="text" name="odpC"><br>
                    <label>Odpowiedz D: </label>
                    <input type="text" name="odpD"><br>
                    <label>Poprawna odpowiedz: </label>
                    <select name="poprawnaOdp">
                        <option value="A">Odpowiedz A</option>
                        <option value="B">Odpowiedz B</option>
                        <option value="C">Odpowiedz C</option>
                        <option value="D">Odpowiedz D</option>
                    </select><br>
                </div>
                <label>Czas trwania (w sekundach):</label>
                <input type="number" id="czasTrwania" name="czasTrwania"><br>
                <button onclick="dodajNewsa()">Dodaj newsa</button>
            </div>
        </div>
        <div id="baza" style="display: none;">
            <h1>Baza newsów</h1>
            <div id="tabelaBaza">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Rodzaj</th>
                            <th>Tytuł / Treść</th>
                            <th>Akcje</th>
                        </tr>
                    </thead>
                    <tbody id="wierszeBazy"></tbody>
                </table>
            </div>
            <div id="edytujDane" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="naglowekEdycji">
                <div id="formularzEdytuj">
                </div>
            </div>
        </div>
        <div id="podglad">
            <iframe src="index.html?preview=true"></iframe>
            <button id="trybPytan" type="button" onclick="przelaczTrybPytan()">Zmień tryb pytań</button>
        </div>
    </div>
    <script>
        const previewFrame = document.querySelector('#podglad iframe');
        const trybPytan = document.getElementById('trybPytan');
        let previewVideoUrl = null;
        let pokazujOdpowiedz = false;
        let wybranyNewsZBazy = null;
        let operacja = "dodaj";
        let newsIdDoEdycji = null;

        function getDane(formularzId = "formularzDodaj") {
            const formularz = document.getElementById(formularzId);
            const rodzaj = formularz.querySelector('[name="rodzaj"]').value;
            const czasTrwania = parseInt(formularz.querySelector('[name="czasTrwania"]').value, 10);
            if (isNaN(czasTrwania) || czasTrwania <= 0) {
                alert('Czas trwania musi być liczbą większą od zera.');
                return null;
            }
            let dane = new FormData();
            dane.append('rodzaj', rodzaj);
            dane.append('czasTrwania', czasTrwania);

            if (rodzaj === 'zdjecie' || rodzaj === 'wideo') {
                const tytul = formularz.querySelector('[name="tytul"]').value.trim();
                const opis = formularz.querySelector('[name="opis"]').value.trim();
                const plikInput = formularz.querySelector('[name="plik"]');
                const plik = plikInput.files[0];

                if (!tytul || !opis || !plik) {
                    alert('Wszystkie pola muszą być wypełnione.');
                    return;
                }

                dane.append('tytul', tytul);
                dane.append('opis', opis);
                dane.append('plik', plik);
            } else if (rodzaj === 'pytanie_testowe') {
                const trescPytania = formularz.querySelector('[name="trescPytania"]').value.trim();
                const odpA = formularz.querySelector('[name="odpA"]').value.trim();
                const odpB = formularz.querySelector('[name="odpB"]').value.trim();
                const odpC = formularz.querySelector('[name="odpC"]').value.trim();
                const odpD = formularz.querySelector('[name="odpD"]').value.trim();
                const poprawnaOdp = formularz.querySelector('[name="poprawnaOdp"]').value;

                if (!trescPytania || !odpA || !odpB || !odpC || !odpD) {
                    alert('Wszystkie pola muszą być wypełnione.');
                    return;
                }

                dane.append('trescPytania', trescPytania);
                dane.append('odpA', odpA);
                dane.append('odpB', odpB);
                dane.append('odpC', odpC);
                dane.append('odpD', odpD);
                dane.append('poprawnaOdp', poprawnaOdp);
            } else {
                alert('Nieznany rodzaj newsa.');
                return null;
            }
            return dane;
        }
        function dodajNewsa() {
            const dane = getDane();
            if (!dane) return;
            fetch('addNews.php', {
                method: 'POST',
                body: dane
            }).then((odpowiedz) => odpowiedz.text()).then((tekst) => {
                let wynik;
                try {
                    wynik = JSON.parse(tekst);
                } catch (blad) {
                    throw new Error('Serwer zwrócił nieprawidłową odpowiedź. Sprawdź limit rozmiaru pliku w PHP.');
                }
                if (!wynik.sukces) {
                    throw new Error(wynik.komunikat || 'Nie udało się dodać newsa.');
                }
                alert(wynik.komunikat);
                pobierzNewsyDoTabeli();
            }).catch((blad) => {
                alert('Błąd: ' + blad.message);
            });
        }

        function zmienWidok(widok) {
            document.getElementById('dodajNewsa').style.display = widok === 'dodajNewsa' ? '' : 'none';
            document.getElementById('baza').style.display = widok === 'baza' ? '' : 'none';
            document.getElementById('obszarRoboczy').classList.toggle('widok-bazy', widok === 'baza');
            if (widok === 'baza') {
                pobierzNewsyDoTabeli();
                if (wybranyNewsZBazy) {
                    updatePreview(null, wybranyNewsZBazy);
                } else {
                    updatePreview('dodaj');
                }
                operacja = "przegladaj";
            } else {
                wybranyNewsZBazy = null;
                pokazujOdpowiedz = false;
                operacja = "dodaj";
                updateFormFields('dodaj');
                updatePreview('dodaj');
            }
        }

        function edytujNewsa(news) {
            if (!news) return;
            let bazaDiv = document.getElementById('baza');
            let h1 = bazaDiv.querySelector('h1');
            let previousContent = h1.textContent;
            h1.textContent = 'Edytuj newsa';
            let tabelaDiv = document.getElementById('tabelaBaza');
            tabelaDiv.style.display = 'none';
            
            const edytujDaneDiv = document.getElementById('edytujDane');
            edytujDaneDiv.style.display = 'block';
            const formularz = document.getElementById('formularzEdytuj');
            let media = formularz.querySelector('[type="media"]');
            let pytanie = formularz.querySelector('[type="pytanie_testowe"]');
            formularz.querySelector('[name="rodzaj"]').value = news.rodzaj;
            if (news.rodzaj == "zdjecie" || news.rodzaj == "wideo") {
                media.style.display = 'block';
                pytanie.style.display = 'none';
                formularz.querySelector('[name="tytul"]').value = news.tytul;
                formularz.querySelector('[name="opis"]').value = news.opis;
                formularz.querySelector('[name="czasTrwania"]').value = news.czas;
            } else if (news.rodzaj == "pytanie_testowe") {
                media.style.display = 'none';
                pytanie.style.display = 'block';
                formularz.querySelector('[name="trescPytania"]').value = news.tresc;
                formularz.querySelector('[name="odpA"]').value = news.odpowiedzi.A;
                formularz.querySelector('[name="odpB"]').value = news.odpowiedzi.B;
                formularz.querySelector('[name="odpC"]').value = news.odpowiedzi.C;
                formularz.querySelector('[name="odpD"]').value = news.odpowiedzi.D;
                formularz.querySelector('[name="poprawnaOdp"]').value = news.poprawnaOdpowiedz;
                formularz.querySelector('[name="czasTrwania"]').value = news.czas;
            }
            formularz.style.display = 'block';
            newsIdDoEdycji = news.id;
        }

        async function zapiszZmiany() {
            let dane = getDane('formularzEdytuj');
            if (!dane) return;
            if (!newsIdDoEdycji) {
                alert('Nie można zapisać zmian: brak ID newsa do edycji.');
                return;
            }
            dane.append('id', newsIdDoEdycji);
            try {
                let response = await fetch("updateNews.php", {
                    method: "POST",
                    body: dane,
                });
                let wynik = await response.json();
                if (wynik.sukces) {
                    alert(wynik.komunikat);
                    przywrocBaze();
                }
                else
                    alert("Nie udalo sie zapisacs zmian, sprobuj ponownie. Blad: " + (wynik.komunikat || "Nieznany blad"));
            } catch (error) {
                console.error('Błąd podczas przygotowywania danych do wysłania:', error);
                alert('Wystąpił błąd podczas przygotowywania danych do wysłania. Sprawdź konsolę dla szczegółów.');
            }
            pobierzNewsyDoTabeli();
        }

        async function usunNewsa(id) {
            if (!confirm("Czy napewno chcesz usunac newsa o ID: " + id + " ?"))
                return;
            try {
                let response = await fetch('deleteNews.php', {
                    method: "POST",
                    body: new URLSearchParams({id: id}),
                });
                let wynik = await response.json();
                if (wynik.sukces) {
                    alert(wynik.komunikat);
                    pobierzNewsyDoTabeli();
                }
                else 
                    alert(wynik.komunikat);
            } catch (error) {
                console.error("Błąd podczas usuwania newsa: " + error);
                alert("Wystapil blad podczas usuwania newsa o id: " + id);
            }
        }

        async function przelaczWidocznosc(newsId, przycisk) {
            try {
                let response = await fetch('changeVisibility.php', {
                    method: "POST",
                    body: new URLSearchParams({id: newsId}),
                });
                let wynik = await response.json();
                if (wynik.sukces) 
                    pobierzNewsyDoTabeli();
            } catch (error) {
                console.error("Blad podczas przelaczania widocznosci: " + error);
                alert("Wystapil blad, sprobuj ponownie");
            }
        }

        function pobierzNewsyDoTabeli() {
            const wiersze = document.getElementById('wierszeBazy');
            wiersze.innerHTML = '<tr><td colspan="4">Ładowanie danych...</td></tr>';

            fetch('getAllNews.php')
                .then((odpowiedz) => odpowiedz.json())
                .then((wynik) => {
                    if (!wynik.sukces) {
                        throw new Error(wynik.komunikat || 'Nie udało się pobrać danych.');
                    }

                    wiersze.innerHTML = '';
                    wynik.newsy.forEach((news) => {
                        const wiersz = document.createElement('tr');
                        const id = document.createElement('td');
                        const rodzaj = document.createElement('td');
                        const tresc = document.createElement('td');
                        const akcje = document.createElement('td');

                        id.textContent = news.id;
                        rodzaj.textContent = news.rodzaj;
                        let skroconaTresc = '(brak tresci)';
                        if (news.tresc && news.tresc.length > 20) 
                            skroconaTresc = news.tresc.substring(0, 20) + '...';
                        if (news.tresc && news.tresc.length <= 20) 
                            skroconaTresc = news.tresc;
                        tresc.textContent = skroconaTresc;

                        akcje.classList.add('akcjeTd');
                        const edytujBtn = document.createElement('button');
                        edytujBtn.textContent = 'Edytuj';
                        edytujBtn.addEventListener('click', () => {
                            edytujNewsa(news);
                            operacja = "edytuj";
                        });
                        akcje.appendChild(edytujBtn);

                        const ukryjBtn = document.createElement('button');
                        if (news.czyUkryty == 1)
                            ukryjBtn.textContent = "Pokaż";
                        else
                            ukryjBtn.textContent = "Ukryj";
                        ukryjBtn.addEventListener("click", () => {
                            przelaczWidocznosc(news.id, ukryjBtn);
                        });
                        akcje.appendChild(ukryjBtn);

                        const usunBtn = document.createElement('button');
                        usunBtn.textContent = "Usuń";
                        usunBtn.addEventListener("click", () => {
                            usunNewsa(news.id);
                        });
                        akcje.appendChild(usunBtn);

                        wiersz.append(id, rodzaj, tresc, akcje);
                        wiersz.classList.add('wiersz-newsa');
                        wiersz.addEventListener('click', () => {
                            wybranyNewsZBazy = news;
                            pokazujOdpowiedz = false;
                            updatePreview(null, news);
                        });
                        wiersze.appendChild(wiersz);
                    });
                })
                .catch((blad) => {
                    console.error('Błąd podczas pobierania danych:', blad);
                    wiersze.innerHTML = '<tr><td colspan="4">Błąd: ' + blad.message + '</td></tr>';
                });
        }

        function updateFormFields(type) {
            let formularz;
            if (type == "dodaj") {
                formularz = document.getElementById('formularzDodaj');
            } else if (type == "edytuj") {
                formularz = document.getElementById('formularzEdytuj');
            }
            const typeSelection = formularz.querySelector('select[name="rodzaj"]').value;
                formularz.querySelectorAll('div[type]').forEach((section) => {
                    const sectionType = section.getAttribute('type');
                    if (sectionType == "media" && typeSelection == "zdjecie" || typeSelection == "wideo")
                        section.style.display = '';
                    else if (sectionType == "pytanie_testowe" && typeSelection == "pytanie_testowe")
                        section.style.display = '';
                    else
                        section.style.display = 'none';
                });
                formularz.querySelector('input[name="plik"]').accept = type === 'wideo' ? 'video/*' : 'image/*';
        }

        function updatePreview(type, news) {
            if (typeof type === 'undefined') {
                type = 'dodaj';
            }
            if (typeof type === 'object' && type !== null) {
                news = type;
                type = 'dodaj';
            }
            const podglad = previewFrame.contentDocument;
            if (!podglad || podglad.readyState !== 'complete' || !podglad.getElementById('mainTitle')) return;

            let dane;
            if (news) {
                dane = news;
            } else {
                let formularzId;
                if (type === 'edytuj') {
                    formularzId = 'formularzEdytuj';
                } else {
                    formularzId = 'formularzDodaj';
                }
                const formularz = document.getElementById(formularzId);
                if (!formularz) {
                    throw new Error('Nie znaleziono formularza podglądu: ' + formularzId);
                }
                dane = {
                    rodzaj: formularz.querySelector('select[name="rodzaj"]').value,
                    tytul: formularz.querySelector('[name="tytul"]').value || 'Tytul newsa',
                    opis: formularz.querySelector('[name="opis"]').value || 'Opis newsa',
                    plik: formularz.querySelector('[name="plik"]').files[0] || null,
                    trescPytania: formularz.querySelector('[name="trescPytania"]').value || 'Tresc pytania',
                    odpowiedzi: {
                        A: formularz.querySelector('[name="odpA"]').value || 'Odpowiedz A',
                        B: formularz.querySelector('[name="odpB"]').value || 'Odpowiedz B',
                        C: formularz.querySelector('[name="odpC"]').value || 'Odpowiedz C',
                        D: formularz.querySelector('[name="odpD"]').value || 'Odpowiedz D',
                    },
                    poprawnaOdpowiedz: formularz.querySelector('[name="poprawnaOdp"]').value || 'A',
                };
            }
            const rodzaj = dane.rodzaj;
            const tytulGlowny = podglad.getElementById('mainTitle');
            const podtytul = podglad.getElementById('subtitle');
            const pytanie = podglad.getElementById('question');
            const obraz = podglad.getElementById('mainImage');
            const wideo = podglad.getElementById('mainVideo');

            trybPytan.style.display = rodzaj === 'pytanie_testowe' ? 'inline-flex' : 'none';
            trybPytan.textContent = pokazujOdpowiedz
                ? 'Pokaż normalne odpowiedzi'
                : 'Pokaż poprawną odpowiedź';
            tytulGlowny.querySelector('.scroll-text').textContent = dane.tytul || 'Tytul newsa';
            podtytul.querySelector('.scroll-text').textContent = dane.opis || 'Opis newsa';

            if (rodzaj === 'pytanie_testowe') {
                obraz.style.display = 'none';
                wideo.pause();
                wideo.style.display = 'none';
                pytanie.style.display = 'block';
                podglad.getElementById('questionText').textContent =
                    dane.pytanie || dane.trescPytania || 'Tresc pytania';
                ['A', 'B', 'C', 'D'].forEach((litera) => {
                    const odpowiedz = podglad.getElementById('answer' + litera);
                    if (odpowiedz) {
                        odpowiedz.textContent = litera + '. ' +
                            (dane.odpowiedzi[litera] || 'Odpowiedz ' + litera);
                        odpowiedz.className = 'answer';
                        if (pokazujOdpowiedz) {
                            odpowiedz.className = dane.poprawnaOdpowiedz === litera
                                || dane.poprawnaOdp === 'odp' + litera
                                ? 'correctAnswer' : 'wrongAnswer';
                        }
                    }
                });
            } else {
                pytanie.style.display = 'none';
                obraz.style.display = rodzaj === 'zdjecie' ? 'block' : 'none';
                wideo.style.display = rodzaj === 'wideo' ? 'block' : 'none';
                const plik = dane.plik || (rodzaj === 'zdjecie' ? 'aleje.jpg' : 'domanskiDance.mp4');

                if (rodzaj === 'zdjecie' && plik) {
                    if (plik instanceof File) {
                        const czytnik = new FileReader();
                        czytnik.addEventListener('load', () => { obraz.src = czytnik.result; });
                        czytnik.readAsDataURL(plik);
                    } else {
                        obraz.src = 'visuals/' + plik;
                    }
                }
                if (rodzaj === 'wideo' && plik) {
                    const zrodlo = wideo.querySelector('source');
                    const adres = plik instanceof File ? URL.createObjectURL(plik) : 'visuals/' + plik;
                    if (previewVideoUrl) URL.revokeObjectURL(previewVideoUrl);
                    previewVideoUrl = plik instanceof File ? adres : null;
                    zrodlo.src = adres;
                    zrodlo.type = plik.type || 'video/mp4';
                    wideo.loop = true;
                    wideo.muted = false;
                    wideo.volume = 1;
                    wideo.load();
                    wideo.play().catch((blad) => {
                        console.warn('Podgląd wideo wymaga uruchomienia przez użytkownika:', blad);
                    });
                }
            }
        }

        function przelaczTrybPytan() {
            pokazujOdpowiedz = !pokazujOdpowiedz;
            if (operacja === "edytuj") {
                updatePreview('edytuj');
            } else if (operacja === "przegladaj") {
                updatePreview(null, wybranyNewsZBazy);
            } else {
                updatePreview('dodaj');
            }
        }

        function przywrocBaze() {
            document.getElementById('edytujDane').style.display = 'none';
            document.getElementById('baza').querySelector('h1').textContent = 'Baza newsów';
            document.getElementById('tabelaBaza').style.display = 'block';
            operacja = "przegladaj";
        }

        document.querySelector('#formularzDodaj [name="rodzaj"]').addEventListener('change', () => {
            updateFormFields('dodaj');
            updatePreview('dodaj');
        });
        document.querySelectorAll('#formularzDodaj input, #formularzDodaj select').forEach((field) => {
            field.addEventListener('input', () => {
                wybranyNewsZBazy = null;
                updatePreview("dodaj");
            });
            field.addEventListener('change', () => {
                wybranyNewsZBazy = null;
                updatePreview("dodaj");
            });
        });
        previewFrame.addEventListener('load', () => updatePreview("dodaj", wybranyNewsZBazy));
        updateFormFields("dodaj");
        zmienWidok('dodajNewsa');

        const formularzEdytuj = document.getElementById('formularzEdytuj');
        formularzEdytuj.innerHTML = document.querySelector('#formularzDodaj').innerHTML;
        formularzEdytuj.querySelector('h1').remove();
        let zapiszBtn = formularzEdytuj.querySelector('button');
        zapiszBtn.type = 'zapisz';
        zapiszBtn.textContent = 'Zapisz zmiany';
        zapiszBtn.removeAttribute('onclick');
        zapiszBtn.addEventListener('click', () => {
            zapiszZmiany();
        });
        let anulujBtn = document.createElement('button');
        anulujBtn.type = 'anuluj';
        anulujBtn.textContent = 'Anuluj';
        anulujBtn.addEventListener('click', () => {
            przywrocBaze();
        });
        formularzEdytuj.appendChild(anulujBtn);

        document.querySelectorAll('#formularzEdytuj input, #formularzEdytuj select').forEach((field) => {
            field.addEventListener('input', () => {
                wybranyNewsZBazy = null;
                updatePreview("edytuj");
            });
            field.addEventListener('change', () => {
                wybranyNewsZBazy = null;
                updatePreview("edytuj");
            });
        })
        document.querySelector('#formularzEdytuj [name="rodzaj"]').addEventListener('change', () => {
            updateFormFields('edytuj');
            updatePreview('edytuj');
        });
    </script>
</body>
</html>