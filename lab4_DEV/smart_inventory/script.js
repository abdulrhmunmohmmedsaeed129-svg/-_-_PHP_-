document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-confirm]').forEach(function (element) {
        element.addEventListener('click', function (event) {
            if (!window.confirm(element.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });

    var workspace = document.querySelector('.product-workspace');
    if (!workspace) {
        return;
    }

    var tabs = {
        add: document.getElementById('add-tab'),
        edit: document.getElementById('edit-tab')
    };
    var panels = {
        add: document.getElementById('add-panel'),
        edit: document.getElementById('edit-panel')
    };

    function activateTab(name) {
        Object.keys(tabs).forEach(function (key) {
            var active = key === name;
            tabs[key].setAttribute('aria-selected', active ? 'true' : 'false');
            panels[key].hidden = !active;
        });
    }

    tabs.add.addEventListener('click', function () { activateTab('add'); });
    tabs.edit.addEventListener('click', function () { activateTab('edit'); });
    activateTab(workspace.getAttribute('data-active-tab') === 'edit' ? 'edit' : 'add');

    document.querySelectorAll('.tab-button').forEach(function (tab) {
        tab.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
                var nextTab = tab === tabs.add ? tabs.edit : tabs.add;
                nextTab.focus();
                activateTab(nextTab === tabs.add ? 'add' : 'edit');
            }
        });
    });

    document.querySelectorAll('.form-stack').forEach(function (form) {
        var price = form.querySelector('input[name="price"]');
        var discount = form.querySelector('input[name="discount_coupon"]');
        var preview = form.querySelector('[data-remaining-preview]');
        if (!price || !discount || !preview) {
            return;
        }

        function updateRemaining() {
            var amount = Number(price.value);
            var coupon = Number(discount.value);
            preview.textContent = Number.isFinite(amount) && Number.isFinite(coupon) && amount >= coupon
                ? (amount - coupon).toFixed(2)
                : '—';
        }

        price.addEventListener('input', updateRemaining);
        discount.addEventListener('input', updateRemaining);
        updateRemaining();
    });
});
