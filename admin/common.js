const dummyData = {
    products: {
        '1': { id: '1', name: 'Rimless Glass Tank 20L', price: '2490', stock: 0, status: 'Out of Stock', category: 'Aquarium Supplies', description: '', image: 'https://tse3.mm.bing.net/th/id/OIP.e5BhXDqCDEywTxB6yAEx9QAAAA?rs=1&pid=ImgDetMain&o=7&rm=3' },
        '2': { id: '2', name: 'Rimless Glass Tank 40L', price: '4490', stock: 15, status: 'In Stock', category: 'Aquarium Supplies', description: '', image: 'https://tse4.mm.bing.net/th/id/OIP.1r02M9tElKTrpgmfwdmniAHaHa?rs=1&pid=ImgDetMain&o=7&rm=3' },
        '3': { id: '3', name: 'Acrylic Nano Tank 10L', price: '1890', stock: 30, status: 'In Stock', category: 'Aquarium Supplies', description: '', image: 'https://tse2.mm.bing.net/th/id/OIP.hHiv0j6Xg8awOc_k9_fpLAHaHa?rs=1&pid=ImgDetMain&o=7&rm=3' },
        '4': { id: '4', name: 'Eco Sand Substrate 5kg', price: '780', stock: 50, status: 'In Stock', category: 'Aquarium Supplies', description: '', image: 'https://th.bing.com/th/id/R.70774a361bfd52b551304c8cefdc49eb?rik=Cg3D6PZoxzWQVA&riu=http%3a%2f%2fcharterhouse-aquatics.com%2fcdn%2fshop%2fproducts%2ftmc-eco-sand-fine-4kg-711931.jpg%3fv%3d1706198476&ehk=irDtjPsxDKmqWf49izPIFgNDEy978713bo37V3TbrYA%3d&risl=&pid=ImgRaw&r=0' },
        '5': { id: '5', name: 'Nutrient Soil 8L', price: '1290', stock: 40, status: 'In Stock', category: 'Aquarium Supplies', description: '', image: 'https://5.imimg.com/data5/PJ/SK/LR/SELLER-4963970/organic-jaggery-1000x1000.jpg' },
        '6': { id: '6', name: 'Water Conditioner (250ml)', price: '360', stock: 75, status: 'In Stock', category: 'Aquarium Supplies', description: '', image: 'https://www.whitlynaquatics.com/cdn/shop/files/Fluval-A8344-Liquid-Water-Conditioner-500ml-16.9oz-F-Canada.jpg?v=1693592081&width=900' },
        '7': { id: '7', name: 'Bacterial Starter 100ml', price: '410', stock: 60, status: 'In Stock', category: 'Aquarium Supplies', description: '', image: 'https://tse3.mm.bing.net/th/id/OIP.W8rfjY44Q_PJFFdC217gawHaHa?rs=1&pid=ImgDetMain&o=7&rm=3' },
        '8': { id: '8', name: 'Acrylic Cube Tank 20L', price: '2190', stock: 10, status: 'In Stock', category: 'Aquarium Supplies', description: '', image: 'https://th.bing.com/th/id/OIP.3GuBhnRuj25MD8C0mGnHCAHaGu?o=7rm=3&rs=1&pid=ImgDetMain&o=7&rm=3' },
        '9': { id: '9', name: 'Glass Terrarium Dome (M)', price: '1490', stock: 25, status: 'In Stock', category: 'Terrarium Supplies', description: '', image: 'https://tse2.mm.bing.net/th/id/OIP.sKovD3fKr3neHve2Z0DfRQHaHa?w=580&h=580&rs=1&pid=ImgDetMain&o=7&rm=3' },
        '10': { id: '10', name: 'Glass Terrarium Cylinder (L)', price: '1890', stock: 18, status: 'In Stock', category: 'Terrarium Supplies', description: '', image: 'https://ecoglassworks.com/eng_pl_Glass-terrarium-Cylinder-22-5-17-W-592III-side-hole-H-29cm-D-18cm-3454_1.jpg' },
        '11': { id: '11', name: 'Spider Wood (Medium)', price: '650', stock: 55, status: 'In Stock', category: 'Terrarium Supplies', description: '', image: 'https://www.fishworldaquarium.com.au/wp-content/uploads/2020/06/F6013-Extra-Large-Spider-Wood-60-80cm-2048x1529.jpg' },
        '12': { id: '12', name: 'Seiryu Stone 2kg', price: '560', stock: 70, status: 'In Stock', category: 'Terrarium Supplies', description: '', image: 'https://i0.wp.com/www.aquasnails.com/wp-content/uploads/2021/11/seiryu-stone-04.jpg?resize=1536%2C1536&ssl=1' },
        '13': { id: '13', name: 'Terrarium Mix Substrate 5L', price: '490', stock: 80, status: 'In Stock', category: 'Terrarium Supplies', description: '', image: 'https://th.bing.com/th/id/OIP.WAa-fq--BqX4oEGC6OCZGgHaHa?o=7rm=3&rs=1&pid=ImgDetMain&o=7&rm=3' },
        '14': { id: '14', name: 'Coco Husk Chips 3L', price: '280', stock: 100, status: 'In Stock', category: 'Terrarium Supplies', description: '', image: 'https://down-ph.img.susercontent.com/file/br-11134202-23030-74k026f2r0nva5' },
        '15': { id: '15', name: 'Hand Mister (Fine Spray)', price: '390', stock: 90, status: 'In Stock', category: 'Terrarium Supplies', description: '', image: 'https://down-my.img.susercontent.com/file/sg-11134202-22120-c9eav57s7jkvcd' },
        '16': { id: '16', name: 'Auto Misting Kit', price: '2590', stock: 12, status: 'In Stock', category: 'Terrarium Supplies', description: '', image: 'image.png' },
        '17': { id: '17', name: 'Anubias Nana', price: '290', stock: 150, status: 'In Stock', category: 'Plants', description: '', image: 'https://www.aquariumcoop.com/cdn/shop/files/anubias-nana-00810055290680-31666974588997.jpg?v=1697616550&width=1024' },
        '18': { id: '18', name: 'Java Fern (Microsorum)', price: '250', stock: 200, status: 'In Stock', category: 'Plants', description: '', image: 'https://greenwateraquascapes.com/wp-content/uploads/2021/02/Microsorum-Pteropus-Java-Fern-2.jpg' },
        '19': { id: '19', name: 'Dwarf Hairgrass Pot', price: '320', stock: 80, status: 'In Stock', category: 'Plants', description: '', image: 'https://www.aqualifeaquarium.com.au/assets/thumbL/9342542135606.jpg?20201112190921' },
        '20': { id: '20', name: 'Buchephalandra Mini', price: '450', stock: 60, status: 'In Stock', category: 'Plants', description: '', image: 'https://tse3.mm.bing.net/th/id/OIP.P3yXeWUfrTQBZgzP4e82agHaHa?rs=1&pid=ImgDetMain&o=7&rm=3' },
        '21': { id: '21', name: 'Fittonia Nerve Plant', price: '190', stock: 95, status: 'In Stock', category: 'Plants', description: '', image: 'https://tse2.mm.bing.net/th/id/OIP.YJLEqMAehBxtFTb7N1gFeQHaHa?rs=1&pid=ImgDetMain&o=7&rm=3' },
        '22': { id: '22', name: 'Peperomia Prostrata', price: '220', stock: 85, status: 'In Stock', category: 'Plants', description: '', image: 'https://mikroklimat.pl/wp-content/uploads/2023/03/P1189626.jpg' },
        '23': { id: '23', name: 'Java Moss Cup', price: '210', stock: 120, status: 'In Stock', category: 'Plants', description: '', image: 'https://tse2.mm.bing.net/th/id/OIP.e15YAPLRR1i_Z1Rr0S-uxgHaHa?rs=1&pid=ImgDetMain&o=7&rm=3' },
        '24': { id: '24', name: 'Christmas Moss Pad', price: '230', stock: 110, status: 'In Stock', category: 'Plants', description: '', image: 'https://m.media-amazon.com/images/I/51qYtKC5KfL._SL500_.jpg' },
        '25': { id: '25', name: 'LED Light Bar 30cm', price: '890', stock: 45, status: 'In Stock', category: 'Lighting & Heating', description: '', image: 'https://tse3.mm.bing.net/th/id/OIP.9ywJIxUeQFQrpMCq9Rlw2gHaHa?rs=1&pid=ImgDetMain&o=7&rm=3' },
        '26': { id: '26', name: 'LED Light Bar 60cm', price: '1390', stock: 35, status: 'In Stock', category: 'Lighting & Heating', description: '', image: 'https://tse2.mm.bing.net/th/id/OIP.VV05JXHTwfYy7MHjgeHl4AHaHa?rs=1&pid=ImgDetMain&o=7&rm=3' },
        '27': { id: '27', name: 'Clip-on LED Nano', price: '790', stock: 50, status: 'In Stock', category: 'Lighting & Heating', description: '', image: 'https://tse4.mm.bing.net/th/id/OIP.uh_WAYWLbmRq-FB_inC-CQHaHa?rs=1&pid=ImgDetMain&o=7&rm=3' },
        '28': { id: '28', name: 'Submersible Heater 50W', price: '520', stock: 65, status: 'In Stock', category: 'Lighting & Heating', description: '', image: 'https://www.aquatop.com/mm5/graphics/00000001/4/aquatop-aquarium-submersible-glass-heater-50w-gh50-14.jpg' },
        '29': { id: '29', name: 'Submersible Heater 100W', price: '680', stock: 55, status: 'In Stock', category: 'Lighting & Heating', description: '', image: 'https://tse4.mm.bing.net/th/id/OIP.yP3yooUnmC2YjCXtJGr4uAHaHa?w=1001&h=1001&rs=1&pid=ImgDetMain&o=7&rm=3' },
        '30': { id: '30', name: 'Digital Thermostat', price: '990', stock: 40, status: 'In Stock', category: 'Lighting & Heating', description: '', image: 'https://tse1.mm.bing.net/th/id/OIP.zry6mDcaR8iNDW4zBwdkkgHaHa?w=560&h=560&rs=1&pid=ImgDetMain&o=7&rm=3' },
        '31': { id: '31', name: 'Clip-on Terrarium Lamp', price: '860', stock: 30, status: 'In Stock', category: 'Lighting & Heating', description: '', image: 'https://th.bing.com/th/id/R.c551f3f3124dbfe7987127c5d1be37c4?rik=o5fg1QVezdjY3A&riu=http%3a%2f%2fwarisanlighting.com%2fwp-content%2fuploads%2f2016%2f06%2fTerrarium-lamp-photo-4.jpg&ehk=zL0IfWeZZGiDeWInixms%2fNvI1lAtQJa%2b8xXVnC1nQos%3d&risl=&pid=ImgRaw&r=0' },
        '32': { id: '32', name: 'Heat Mat (Small)', price: '590', stock: 25, status: 'In Stock', category: 'Lighting & Heating', description: '', image: 'https://th.bing.com/th/id/OIP.kwAn7GJZ4EM7lfzfAfA1fAHaHa?o=7rm=3&rs=1&pid=ImgDetMain&o=7&rm=3' },
        '33': { id: '33', name: 'HOB Filter 300L/h', price: '720', stock: 70, status: 'In Stock', category: 'Filtration', description: '', image: 'https://down-ph.img.susercontent.com/file/br-11134202-23030-74k026f2r0nva5' },
        '34': { id: '34', name: 'HOB Filter 500L/h', price: '980', stock: 60, status: 'In Stock', category: 'Filtration', description: '', image: 'https://down-my.img.susercontent.com/file/sg-11134202-22120-c9eav57s7jkvcd' },
        '35': { id: '35', name: 'Canister Filter 800L/h', price: '2990', stock: 20, status: 'In Stock', category: 'Filtration', description: '', image: 'https://th.bing.com/th/id/R.357985bd17d9869bce34e112f048ff82?rik=XjQusk9VSS9cWw&riu=http%3a%2f%2fwww.fishyph.com%2fcdn%2fshop%2fproducts%2fSunsun-302.jpg%3fv%3d1658209078&ehk=3bHrZSuvMzXmUB2iw5nKiILobMHxKPQnDX2kU4lsU%3d&risl=&pid=ImgRaw&r=0' },
        '36': { id: '36', name: 'Canister Filter 1200L/h', price: '3990', stock: 15, status: 'In Stock', category: 'Filtration', description: '', image: 'https://th.bing.com/th/id/R.b455c1e9e8f47c5031b212f306912386?rik=v%2fV3%2fFvYd2bHlw&riu=http%3a%2f%2fwww.nma.com.au%2fimages%2fproducts%2fbig%2fFluval_407_Perf_Canister_Filter_1500L_H_1.jpg&ehk=pYh68XjD9gXhHwF1kK7TqY%2f9Rj1Qc0RjWbXwUjJ2D2o%3d&risl=&pid=ImgRaw&r=0' }
    },
    orders: {
        'ord_01': { id: 'ord_01', customer: 'Kaine Andrade', total: '2490', status: 'Shipped', date: '2024-05-15', items: [{name: 'Rimless Glass Tank 20L', qty: 1, price: 2490}] },
        'ord_02': { id: 'ord_02', customer: 'Fergus Pabalan', total: '5780', status: 'Processing', date: '2024-05-16', items: [{name: 'Rimless Glass Tank 40L', qty: 1, price: 4490}, {name: 'Eco Sand Substrate 5kg', qty: 1, price: 780}, {name: 'Bacterial Starter 100ml', qty: 1, price: 410}] },
        'ord_03': { id: 'ord_03', customer: 'Neo Regalado', total: '1490', status: 'Pending', date: '2024-05-16', items: [{name: 'Glass Terrarium Dome (M)', qty: 1, price: 1490}] }
    },
    users: {
        'user_01': { id: 'user_01', name: 'Kaine Andrade', email: 'kaine@gmail.com', status: 'Active', joined: '2023-11-20', recentOrders: ['#ord_01'] },
        'user_02': { id: 'user_02', name: 'Fergus Pabalan', email: 'howard@gmail.com', status: 'Active', joined: '2024-01-05', recentOrders: ['#ord_02'] },
        'user_03': { id: 'user_03', name: 'Neo Regalado', email: 'NeoR@example.com', status: 'Active', joined: '2023-09-10', recentOrders: ['#ord_03'] }
    },
    cms: {
        pages: {
            'page_about': { id: 'page_about', title: 'About Us', content: 'We are a company specializing in aquarium and terrarium supplies, as well as live plants.' },
            'page_privacy': { id: 'page_privacy', title: 'Privacy Policy', content: 'Your privacy is important to us. This policy outlines how we collect, use, and protect your personal information.' },
            'page_terms': { id: 'page_terms', title: 'Terms of Service', content: 'These terms and conditions govern the use of our website. By using our website, you agree to these terms.' },
        },
        banners: {
      banner_001: {
        id: 'banner_001',
        title: 'Summer Sale',
        targetUrl: 'https://example.com/summer-sale',
        image: 'https://via.placeholder.com/300x150?text=Summer+Sale'
      },
      banner_002: {
        id: 'banner_002',
        title: 'New Arrivals',
        targetUrl: 'https://example.com/new-arrivals',
        image: 'https://via.placeholder.com/300x150?text=New+Arrivals'
      },
      banner_003: {
        id: 'banner_003',
        title: 'Holiday Specials',
        targetUrl: 'https://example.com/holiday-specials',
        image: 'https://via.placeholder.com/300x150?text=Holiday+Specials'
      }
    }
  }
};

// Sidebar functions
function openSidebar() {
    const sidebar = document.getElementById("sidebar");
    sidebar.classList.add("sidebar-responsive");
}

function closeSidebar() {
    const sidebar = document.getElementById("sidebar");
    sidebar.classList.remove("sidebar-responsive");
}

// Dropdown functions
function toggleDropdown(dropdownId) {
    const dropdown = document.getElementById(dropdownId);
    if (!dropdown) return;

    document.querySelectorAll('.dropdown-menu').forEach(d => {
        if (d !== dropdown) d.classList.remove('visible');
    });

    dropdown.classList.toggle('visible');
}

// Modal functions
function openModal(modalId, itemId = null) {
    const modal = document.getElementById(modalId);
    
    if (itemId) {
        // Handle modal population based on itemId if needed
    }
    modal.style.display = "block";
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    modal.style.display = "none";
}

// Theme functions
function applyTheme(theme) {
    if (theme === "light") {
        document.body.classList.add("light-theme");
        document.body.classList.remove("dark-theme");
    } else {
        document.body.classList.add("dark-theme");
        document.body.classList.remove("light-theme");
    }
}

// Load saved theme
const savedTheme = localStorage.getItem("theme") || "dark";
applyTheme(savedTheme);

// Image preview setup
function setupImagePreview(inputId, previewId) {
    const input = document.getElementById(inputId);
    const preview = document.getElementById(previewId);
    
    if (input) {
        input.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = `<img src="${e.target.result}" alt="Image Preview">`;
                };
                reader.readAsDataURL(file);
            } else {
                preview.innerHTML = '<span class="material-icons-outlined">add_photo_alternate</span>';
            }
        });
    }
}

// Close dropdowns when clicking outside
window.addEventListener('click', event => {
    if (!event.target.closest('.header-icon')) {
        document.querySelectorAll('.dropdown-menu').forEach(d => d.classList.remove('visible'));
    }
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

// --- Live admin notifications ---
let adminNotificationBadge = null;
let adminNotificationList = null;
let refreshAdminNotifications = null;

(function initAdminNotifications() {
    adminNotificationBadge = document.querySelector('.notification-badge');
    adminNotificationList = document.getElementById('notification-list');
    if (!adminNotificationBadge || !adminNotificationList) return;

    refreshAdminNotifications = async function () {
        try {
            const res = await fetch('../notifications/feed.php', {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            });
            const data = await res.json();
            if (!data.success) return;

            const items = Array.isArray(data.notifications) ? data.notifications : [];
            const unreadCount = items.filter(item => !item.read).length;
            adminNotificationBadge.textContent = unreadCount > 9 ? '9+' : unreadCount;
            adminNotificationBadge.style.display = unreadCount ? 'inline-flex' : 'none';

            if (!items.length) {
                adminNotificationList.innerHTML = '<li><div class=\"notification-item empty\"><span>No notifications yet.</span></div></li>';
                return;
            }

            adminNotificationList.innerHTML = items.map(item => `
                <li>
                    <div class=\"notification-item ${item.read ? '' : 'unread'}\">
                        <span>${item.message}</span>
                        <small>${item.time}</small>
                    </div>
                </li>
            `).join('');
        } catch (error) {
            console.warn('Notification polling failed', error);
        }
    };

    refreshAdminNotifications();
    setInterval(refreshAdminNotifications, 15000);
})();

function markAllNotificationsAsRead() {
    if (!adminNotificationList || !adminNotificationBadge) return false;

    fetch('../notifications/feed.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({ action: 'mark-read' })
    })
        .then(res => res.json())
        .then(data => {
            if (!data.success) return;
            adminNotificationBadge.textContent = '0';
            adminNotificationBadge.style.display = 'none';
            adminNotificationList.querySelectorAll('.notification-item').forEach(item => item.classList.remove('unread'));
            if (typeof refreshAdminNotifications === 'function') {
                refreshAdminNotifications();
            }
        })
        .catch(err => console.warn('Failed to mark notifications as read', err));

    return false;
}