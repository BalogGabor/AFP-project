document.addEventListener('DOMContentLoaded', function() {
    'use strict';

    const torlesGombok = document.querySelectorAll('.btn-delete-record');

    function frissitStatisztika() {
        const userCount = document.querySelectorAll('#users tbody tr').length;
        const freightCount = document.querySelectorAll('#freights tbody tr').length;
        const vehicleCount = document.querySelectorAll('#vehicles tbody tr').length;

        const userStat = document.getElementById('stat-users');
        const freightStat = document.getElementById('stat-freights');
        const vehicleStat = document.getElementById('stat-vehicles');

        if (userStat) userStat.textContent = userCount + ' fő';
        if (freightStat) freightStat.textContent = freightCount + ' db';
        if (vehicleStat) vehicleStat.textContent = vehicleCount + ' db';
    }

    torlesGombok.forEach(function(gomb) {
        gomb.addEventListener('click', function() {
            if (confirm('Biztosan törölni szeretné ezt a rekordot?')) {
                const sor = this.closest('tr');
                if (sor) {
                    sor.remove();
                    frissitStatisztika();
                }
            }
        });
    });

    frissitStatisztika();
});