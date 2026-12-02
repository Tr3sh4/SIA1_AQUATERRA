document.addEventListener('DOMContentLoaded', () => {
    // Example: Show/hide flat rate fee input based on shipping method
    const shippingMethodSelect = document.getElementById('shipping_method');
    const flatRateSection = document.getElementById('flatRateSection');

    function toggleFlatRateSection() {
        if (shippingMethodSelect.value === 'flat_rate') {
            flatRateSection.style.display = 'block';
        } else {
            flatRateSection.style.display = 'none';
        }
    }

    shippingMethodSelect.addEventListener('change', toggleFlatRateSection);
    toggleFlatRateSection();

    // Handle form submissions (general, payment, shipping, notification)
    document.getElementById('generalSettingsForm').addEventListener('submit', e => {
        e.preventDefault();
        alert('General settings saved.');
    });

    document.getElementById('paymentSettingsForm').addEventListener('submit', e => {
        e.preventDefault();
        alert('Payment settings saved.');
    });

    document.getElementById('shippingSettingsForm').addEventListener('submit', e => {
        e.preventDefault();
        alert('Shipping settings saved.');
    });

    document.getElementById('notificationSettingsForm').addEventListener('submit', e => {
        e.preventDefault();
        alert('Notification settings saved.');
    });
});

function setActiveSidebarItem() {
  const currentPage = window.location.pathname.split('/').pop(); // e.g., bundles.html

  document.querySelectorAll('.sidebar-list-item').forEach(item => {
    const link = item.querySelector('a');
    if (link) {
      const href = link.getAttribute('href');

      // If the href matches current page
      if (href === currentPage) {
        item.classList.add('active');
      } else {
        item.classList.remove('active');
      }
    }
  });
}

document.addEventListener('DOMContentLoaded', setActiveSidebarItem);
