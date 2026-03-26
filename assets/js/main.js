// ============================================
// STATE ELECTRICITY BOARD — main.js
// ============================================

// Auto-dismiss alerts after 5 seconds
document.addEventListener('DOMContentLoaded', function () {
    const alerts = document.querySelectorAll('.alert.fade.show');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });

    // Confirm delete
    document.querySelectorAll('.confirm-delete').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            if (!confirm('Are you sure you want to delete this record? This action cannot be undone.')) {
                e.preventDefault();
            }
        });
    });

    // Units live calculator
    const prevInput = document.getElementById('previous_reading');
    const currInput = document.getElementById('current_reading');
    const unitsDisplay = document.getElementById('units_display');

    if (prevInput && currInput && unitsDisplay) {
        function calcUnits() {
            const prev = parseInt(prevInput.value) || 0;
            const curr = parseInt(currInput.value) || 0;
            const units = curr - prev;
            if (units > 0) {
                unitsDisplay.textContent = units + ' Units';
                unitsDisplay.style.color = '#2e7d32';
            } else if (curr > 0 && prev > 0 && units <= 0) {
                unitsDisplay.textContent = 'Invalid!';
                unitsDisplay.style.color = '#c62828';
            } else {
                unitsDisplay.textContent = '--- Units';
                unitsDisplay.style.color = '#5a6a7a';
            }
        }
        prevInput.addEventListener('input', calcUnits);
        currInput.addEventListener('input', calcUnits);
    }

    // Bill live calc (generate_bill.php)
    const unitsInput = document.getElementById('units_val');
    if (unitsInput) {
        unitsInput.addEventListener('change', updateBillCalc);
        updateBillCalc();
    }
});

function updateBillCalc() {
    const units = parseInt(document.getElementById('units_val')?.textContent || document.getElementById('units_val')?.value) || 0;
    let energy = 0;
    if (units <= 100) {
        energy = units * 3;
    } else if (units <= 300) {
        energy = 100 * 3 + (units - 100) * 5;
    } else {
        energy = 100 * 3 + 200 * 5 + (units - 300) * 7;
    }
    const fixed = 150;
    const gst = (energy + fixed) * 0.05;
    const total = energy + fixed + gst;

    const setEl = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
    setEl('calc_energy', '₹' + energy.toFixed(2));
    setEl('calc_fixed', '₹' + fixed.toFixed(2));
    setEl('calc_gst', '₹' + gst.toFixed(2));
    setEl('calc_total', '₹' + total.toFixed(2));
}
