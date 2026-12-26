{{-- Rekenhulp motorrijbewijs: lessen x prijs + CBR-examengeld (9-12-2026). --}}
    <script>
        (function () {
            var box = document.querySelector('[data-licence-calc]'); if (!box) return;
            var cbr = parseFloat(box.dataset.cbr), l = box.querySelector('[data-lessons]'), p = box.querySelector('[data-price]');
            var eur = function (n, d) { return '€ ' + n.toLocaleString('nl-NL', { minimumFractionDigits: d, maximumFractionDigits: d }); };
            var render = function () {
                var lessons = parseInt(l.value, 10) || 0, price = Math.max(0, parseFloat(p.value) || 0), les = lessons * price;
                box.querySelector('[data-out-lessons]').textContent = lessons;
                box.querySelector('[data-total]').textContent = eur(les + cbr, 0);
                box.querySelector('[data-split]').textContent = eur(les, 0) + ' lessen + ' + eur(cbr, 2) + ' examens';
            };
            l.addEventListener('input', render); p.addEventListener('input', render);
        })();
    </script>
