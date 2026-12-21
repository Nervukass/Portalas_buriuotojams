(function () {
    'use strict';

    var mapElement = document.getElementById('zemelapis');
    var messageElement = document.getElementById('zemelapis-zinute');
    var regions = window.portalRegions || [];

    function showMessage(message) {
        if (messageElement) {
            messageElement.textContent = message;
            messageElement.classList.add('map-message-visible');
        }
    }

    function valueOrMissing(value, suffix) {
        return value === null || value === undefined || value === '' ? 'Nėra duomenų' : String(value) + suffix;
    }

    function forecastTime(value) {
        var date = new Date(value);
        if (isNaN(date.getTime())) { return 'Nėra duomenų'; }
        return date.toLocaleString('lt-LT', { timeZone: 'Europe/Vilnius', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit' });
    }

    if (!mapElement || typeof L === 'undefined') {
        showMessage('Nepavyko įkelti interaktyvaus žemėlapio. Patikrinkite interneto ryšį.');
        return;
    }

    var map = L.map('zemelapis', {
        scrollWheelZoom: false
    }).setView([55.1694, 23.8813], 7);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap bendradarbiai',
        maxZoom: 19
    }).addTo(map);

    if (regions.length === 0) {
        showMessage(window.portalMapMessage || 'Vietovių dar nėra.');
        return;
    }

    var bounds = [];

    regions.forEach(function (region) {
        var latitude = Number(region.latitude);
        var longitude = Number(region.longitude);

        if (!isFinite(latitude) || !isFinite(longitude)) {
            return;
        }

        var popup = document.createElement('div');
        var title = document.createElement('strong');
        var description = document.createElement('p');

        title.textContent = region.name;
        if (region.forecastTimeUtc) {
            description.innerHTML = '';
            var details = [
                ['Artimiausia prognozė', forecastTime(region.forecastTimeUtc)],
                ['Vėjo stiprumas', valueOrMissing(region.windSpeed, ' kn')],
                ['Vėjo kryptis', valueOrMissing(region.windDirectionDeg, '°')],
                ['Oro temperatūra', valueOrMissing(region.temperature, ' °C')],
                ['Vėjo gūsiai', valueOrMissing(region.windGusts, ' kn')]
            ];
            details.forEach(function (item) {
                var line = document.createElement('span');
                line.textContent = item[0] + ': ' + item[1];
                line.style.display = 'block';
                description.appendChild(line);
            });
            if (region.dataStale) {
                var staleLine = document.createElement('span');
                staleLine.textContent = 'Duomenys gali būti pasenę (senesni nei 6 valandos).';
                staleLine.style.display = 'block';
                description.appendChild(staleLine);
            }
        } else {
            description.textContent = 'Artimiausiu metu šiam regionui orų prognozių duomenų nėra. Bandykite vėliau arba pasirinkite kitą regioną.';
        }
        popup.appendChild(title);
        popup.appendChild(description);

        L.marker([latitude, longitude]).addTo(map).bindPopup(popup);
        bounds.push([latitude, longitude]);
    });

    if (bounds.length === 0) {
        showMessage('Vietovių koordinačių nepavyko parodyti žemėlapyje.');
        return;
    }

    if (bounds.length === 1) {
        map.setView(bounds[0], 10);
    } else {
        map.fitBounds(bounds, {
            padding: [36, 36],
            maxZoom: 10
        });
    }
}());
