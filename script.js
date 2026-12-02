// ---------- Data: Categories, Products (45), and Preset Bundles ----------
const CATEGORIES = {
    'Aquarium Supplies': ['Glass Tanks', 'Acrylic Tanks', 'Substrate', 'Water Care'],
    'Terrarium Supplies': ['Glass Terrariums', 'Hardscape', 'Substrate', 'Misting'],
    'Plants': ['Aquarium Plants', 'Terrarium Plants', 'Mosses'],
    'Lighting & Heating': ['LED Lights', 'Heaters', 'Thermostats'],
    'Filtration': ['HOB Filters', 'Canister Filters', 'Sponge Filters', 'Media']
};

const PRODUCTS = [
    // Aquarium Tanks & Substrates (1-8)
    { id: 1, name: 'Rimless Glass Tank 20L', category: 'Aquarium Supplies', subcategory: 'Glass Tanks', price: 2490, rating: 4.7, img: 'https://tse3.mm.bing.net/th/id/OIP.e5BhXDqCDEywTxB6yAEx9QAAAA?rs=1&pid=ImgDetMain&o=7&rm=3', description: 'A sleek and modern rimless glass tank, perfect for showcasing your underwater world. Its minimalist design seamlessly blends into any home decor.' },
    { id: 2, name: 'Rimless Glass Tank 40L', category: 'Aquarium Supplies', subcategory: 'Glass Tanks', price: 4490, rating: 4.8, img: 'https://tse4.mm.bing.net/th/id/OIP.1r02M9tElKTrpgmfwdmniAHaHa?rs=1&pid=ImgDetMain&o=7&rm=3', description: 'Expand your aquatic canvas with this spacious 40L rimless glass tank. Ideal for creating a diverse and thriving ecosystem for your fish and plants.' },
    { id: 3, name: 'Acrylic Nano Tank 10L', category: 'Aquarium Supplies', subcategory: 'Acrylic Tanks', price: 1890, rating: 4.5, img: 'https://tse2.mm.bing.net/th/id/OIP.hHiv0j6Xg8awOc_k9_fpLAHaHa?rs=1&pid=ImgDetMain&o=7&rm=3', description: 'The perfect starter tank, this acrylic nano tank offers crystal-clear viewing and durability. Its compact size makes it a great addition to any desk or small space.' },
    { id: 4, name: 'Eco Sand Substrate 5kg', category: 'Aquarium Supplies', subcategory: 'Substrate', price: 780, rating: 4.6, img: 'https://th.bing.com/th/id/R.70774a361bfd52b551304c8cefdc49eb?rik=Cg3D6PZoxzWQVA&riu=http%3a%2f%2fcharterhouse-aquatics.com%2fcdn%2fshop%2fproducts%2ftmc-eco-sand-fine-4kg-711931.jpg%3fv%3d1706198476&ehk=irDtjPsxDKmqWf49izPIFgNDEy978713bo37V3TbrYA%3d&risl=&pid=ImgRaw&r=0', description: 'Create a natural and healthy foundation for your aquarium with this eco sand substrate. It provides essential nutrients for plants and helps maintain a balanced environment.' },
    { id: 5, name: 'Nutrient Soil 8L', category: 'Aquarium Supplies', subcategory: 'Substrate', price: 1290, rating: 4.8, img: 'https://5.imimg.com/data5/PJ/SK/LR/SELLER-4963970/organic-jaggery-1000x1000.jpg', description: 'This nutrient-rich soil is specially formulated to promote vigorous plant growth in your aquarium. Its unique composition ensures a thriving and vibrant underwater garden.' },
    { id: 6, name: 'Water Conditioner (250ml)', category: 'Aquarium Supplies', subcategory: 'Water Care', price: 360, rating: 4.6, img: 'https://www.whitlynaquatics.com/cdn/shop/files/Fluval-A8344-Liquid-Water-Conditioner-500ml-16.9oz-F-Canada.jpg?v=1693592081&width=900', description: 'Ensure the health and safety of your aquatic pets with this essential water conditioner. It removes harmful chemicals and creates a stable and welcoming environment.' },
    { id: 7, name: 'Bacterial Starter 100ml', category: 'Aquarium Supplies', subcategory: 'Water Care', price: 410, rating: 4.5, img: 'https://tse3.mm.bing.net/th/id/OIP.W8rfjY44Q_PJFFdC217gawHaHa?rs=1&pid=ImgDetMain&o=7&rm=3', description: 'Kickstart your aquarium\'s biological filtration with this bacterial starter. It helps establish a healthy ecosystem by introducing beneficial bacteria.' },
    { id: 8, name: 'Acrylic Cube Tank 20L', category: 'Aquarium Supplies', subcategory: 'Acrylic Tanks', price: 2190, rating: 4.4, img: 'https://th.bing.com/th/id/OIP.3GuBhnRuj25MD8C0mGnHCAHaGu?o=7rm=3&rs=1&pid=ImgDetMain&o=7&rm=3', description: 'Add a touch of modern elegance to your space with this acrylic cube tank. Its unique shape and durable construction make it a stunning focal point for any room.' },

    // Terrarium (9-16)
    { id: 9, name: 'Glass Terrarium Dome (M)', category: 'Terrarium Supplies', subcategory: 'Glass Terrariums', price: 1490, rating: 4.7, img: 'https://tse2.mm.bing.net/th/id/OIP.sKovD3fKr3neHve2Z0DfRQHaHa?w=580&h=580&rs=1&pid=ImgDetMain&o=7&rm=3', description: 'Showcase your miniature landscapes in this elegant glass terrarium dome. Its classic design and clear glass create a captivating display.' },
    { id: 10, name: 'Glass Terrarium Cylinder (L)', category: 'Terrarium Supplies', subcategory: 'Glass Terrariums', price: 1890, rating: 4.6, img: 'https://ecoglassworks.com/eng_pl_Glass-terrarium-Cylinder-22-5-17-W-592III-side-hole-H-29cm-D-18cm-3454_1.jpg', description: 'Create a stunning vertical display with this large glass terrarium cylinder. Its spacious interior allows for a wide range of plant arrangements.' },
    { id: 11, name: 'Spider Wood (Medium)', category: 'Terrarium Supplies', subcategory: 'Hardscape', price: 650, rating: 4.8, img: 'https://www.fishworldaquarium.com.au/wp-content/uploads/2020/06/F6013-Extra-Large-Spider-Wood-60-80cm-2048x1529.jpg', description: 'Add a touch of natural artistry to your terrarium with this medium spider wood. Its intricate branches create a visually stunning centerpiece.' },
    { id: 12, name: 'Seiryu Stone 2kg', category: 'Terrarium Supplies', subcategory: 'Hardscape', price: 560, rating: 4.7, img: 'https://i0.wp.com/www.aquasnails.com/wp-content/uploads/2021/11/seiryu-stone-04.jpg?resize=1536%2C1536&ssl=1', description: 'Create a dramatic and dynamic landscape with these striking Seiryu stones. Their sharp edges and textured surfaces add depth and character to your terrarium.' },
    { id: 13, name: 'Terrarium Mix Substrate 5L', category: 'Terrarium Supplies', subcategory: 'Substrate', price: 490, rating: 4.6, img: 'https://th.bing.com/th/id/OIP.WAa-fq--BqX4oEGC6OCZGgHaHa?o=7rm=3&rs=1&pid=ImgDetMain&o=7&rm=3', description: 'Provide the perfect foundation for your terrarium plants with this specially formulated terrarium mix substrate. It promotes healthy growth and moisture retention.' },
    { id: 14, name: 'Coco Husk Chips 3L', category: 'Terrarium Supplies', subcategory: 'Substrate', price: 280, rating: 4.5, img: 'https://tse2.mm.bing.net/th/id/OIP.ycWfa-5GUxtmDmBtAqMjgHaHa?rs=1&pid=ImgDetMain&o=7&rm=3', description: 'Enhance your terrarium\'s drainage and aeration with these coco husk chips. They help prevent root rot and promote healthy plant growth.' },
    { id: 15, name: 'Hand Mister (Fine Spray)', category: 'Terrarium Supplies', subcategory: 'Misting', price: 390, rating: 4.3, img: 'https://down-ph.img.susercontent.com/file/br-11134202-23030-74k026f2r0nva5', description: 'Maintain the perfect humidity levels in your terrarium with this hand mister. Its fine spray ensures even coverage without overwatering.' },
    { id: 16, name: 'Auto Misting Kit', category: 'Terrarium Supplies', subcategory: 'Misting', price: 2590, rating: 4.6, img: 'image.png', description: 'Take the guesswork out of terrarium care with this auto misting kit. It automatically maintains optimal humidity levels for a thriving ecosystem.' },

    // Plants (17-24)
    { id: 17, name: 'Anubias Nana', category: 'Plants', subcategory: 'Aquarium Plants', price: 290, rating: 4.9, img: 'https://www.aquariumcoop.com/cdn/shop/files/anubias-nana-00810055290680-31666974588997.jpg?v=1697616550&width=1024', description: 'A hardy and beginner-friendly aquarium plant, Anubias Nana adds a touch of lush greenery to any tank. Its slow growth and easy care make it a popular choice.' },
    { id: 18, name: 'Java Fern (Microsorum)', category: 'Plants', subcategory: 'Aquarium Plants', price: 250, rating: 4.8, img: 'https://greenwateraquascapes.com/wp-content/uploads/2021/02/Microsorum-Pteropus-Java-Fern-2.jpg', description: 'This versatile aquarium plant thrives in a variety of conditions. Java Fern\'s intricate leaves provide shelter and beauty to your underwater world.' },
    { id: 19, name: 'Dwarf Hairgrass Pot', category: 'Plants', subcategory: 'Aquarium Plants', price: 320, rating: 4.5, img: 'https://www.aqualifeaquarium.com.au/assets/thumbL/9342542135606.jpg?20201112190921', description: 'Create a lush green carpet in your aquarium with this Dwarf Hairgrass. Its delicate blades provide a natural and calming aesthetic.' },
    { id: 20, name: 'Buchephalandra Mini', category: 'Plants', subcategory: 'Aquarium Plants', price: 450, rating: 4.7, img: 'https://tse3.mm.bing.net/th/id/OIP.P3yXeWUfrTQBZgzP4e82agHaHa?rs=1&pid=ImgDetMain&o=7&rm=3', description: 'Add a unique touch to your aquarium with this mini Buchephalandra. Its vibrant colors and textured leaves create a captivating underwater display.' },
    { id: 21, name: 'Fittonia Nerve Plant', category: 'Plants', subcategory: 'Terrarium Plants', price: 190, rating: 4.6, img: 'https://tse2.mm.bing.net/th/id/OIP.YJLEqMAehBxtFTb7N1gFeQHaHa?rs=1&pid=ImgDetMain&o=7&rm=3', description: 'Brighten up your terrarium with the colorful Fittonia Nerve Plant. Its striking patterns and easy care make it a popular choice for miniature gardens.' },
    { id: 22, name: 'Peperomia Prostrata', category: 'Plants', subcategory: 'Terrarium Plants', price: 220, rating: 4.4, img: 'https://mikroklimat.pl/wp-content/uploads/2023/03/P1189626.jpg', description: 'Add a trailing element to your terrarium with the Peperomia Prostrata, also known as String of Turtles. Its delicate foliage creates a whimsical and charming effect.' },
    { id: 23, name: 'Java Moss Cup', category: 'Plants', subcategory: 'Mosses', price: 210, rating: 4.8, img: 'https://tse2.mm.bing.net/th/id/OIP.e15YAPLRR1i_Z1Rr0S-uxgHaHa?rs=1&pid=ImgDetMain&o=7&rm=3', description: 'Create a natural and textured look in your aquarium or terrarium with this Java Moss Cup. Its versatile nature allows for a variety of creative applications.' },
    { id: 24, name: 'Christmas Moss Pad', category: 'Plants', subcategory: 'Mosses', price: 230, rating: 4.6, img: 'https://m.media-amazon.com/images/I/51qYtKC5KfL._SL500_.jpg', description: 'Add a festive touch to your aquascape or terrarium with this Christmas Moss Pad. Its delicate structure provides shelter and beauty to your miniature world.' },

    // Lighting & Heating (25-32)
    { id: 25, name: 'LED Light Bar 30cm', category: 'Lighting & Heating', subcategory: 'LED Lights', price: 890, rating: 4.5, img: 'https://tse3.mm.bing.net/th/id/OIP.9ywJIxUeQFQrpMCq9Rlw2gHaHa?rs=1&pid=ImgDetMain&o=7&rm=3', description: 'Provide essential lighting for your small aquarium or terrarium with this energy-efficient LED Light Bar. Its compact size and bright output make it a perfect choice.' },
    { id: 26, name: 'LED Light Bar 60cm', category: 'Lighting & Heating', subcategory: 'LED Lights', price: 1390, rating: 4.6, img: 'https://tse2.mm.bing.net/th/id/OIP.VV05JXHTwfYy7MHjgeHl4AHaHa?rs=1&pid=ImgDetMain&o=7&rm=3', description: 'Illuminate your medium-sized aquarium or terrarium with this powerful LED Light Bar. Its adjustable brightness and long lifespan ensure optimal plant growth and viewing pleasure.' },
    { id: 27, name: 'Clip‑on LED Nano', category: 'Lighting & Heating', subcategory: 'LED Lights', price: 790, rating: 4.4, img: 'https://tse4.mm.bing.net/th/id/OIP.uh_WAYWLbmRq-FB_inC-CQHaHa?rs=1&pid=ImgDetMain&o=7&rm=3', description: 'This versatile clip-on LED is perfect for nano aquariums and terrariums. Its adjustable arm and bright light make it easy to position and provide essential illumination.' },
    { id: 28, name: 'Submersible Heater 50W', category: 'Lighting & Heating', subcategory: 'Heaters', price: 520, rating: 4.5, img: 'https://www.aquatop.com/mm5/graphics/00000001/4/aquatop-aquarium-submersible-glass-heater-50w-gh50-14.jpg', description: 'Maintain a consistent water temperature in your small aquarium with this reliable submersible heater. Its automatic thermostat ensures the comfort and health of your fish.' },
    { id: 29, name: 'Submersible Heater 100W', category: 'Lighting & Heating', subcategory: 'Heaters', price: 680, rating: 4.7, img: 'https://tse4.mm.bing.net/th/id/OIP.yP3yooUnmC2YjCXtJGr4uAHaHa?w=1001&h=1001&rs=1&pid=ImgDetMain&o=7&rm=3', description: 'Keep your medium-sized aquarium at the perfect temperature with this powerful submersible heater. Its accurate thermostat and durable construction provide long-lasting performance.' },
    { id: 30, name: 'Digital Thermostat', category: 'Lighting & Heating', subcategory: 'Thermostats', price: 990, rating: 4.6, img: 'https://tse1.mm.bing.net/th/id/OIP.zry6mDcaR8iNDW4zBwdkkgHaHa?w=560&h=560&rs=1&pid=ImgDetMain&o=7&rm=3', description: 'Precisely control the temperature in your terrarium or aquarium with this digital thermostat. Its accurate readings and adjustable settings ensure a stable and healthy environment.' },
    { id: 31, name: 'Clip‑on Terrarium Lamp', category: 'Lighting & Heating', subcategory: 'LED Lights', price: 860, rating: 4.3, img: 'https://th.bing.com/th/id/R.c551f3f3124dbfe7987127c5d1be37c4?rik=o5fg1QVezdjY3A&riu=http%3a%2f%2fwarisanlighting.com%2fwp-content%2fuploads%2f2016%2f06%2fTerrarium-lamp-photo-4.jpg&ehk=zL0IfWeZZGiDeWInixms%2fNvI1lAtQJa%2b8xXVnC1nQos%3d&risl=&pid=ImgRaw&r=0', description: 'Provide essential lighting for your terrarium plants with this convenient clip-on lamp. Its adjustable arm and focused beam allow for precise positioning.' },
    { id: 32, name: 'Heat Mat (Small)', category: 'Lighting & Heating', subcategory: 'Heaters', price: 590, rating: 4.2, img: 'https://th.bing.com/th/id/OIP.kwAn7GJZ4EM7lfzfAfA1fAHaHa?o=7rm=3&rs=1&pid=ImgDetMain&o=7&rm=3', description: 'Create a warm and comfortable environment for your reptiles or seedlings with this small heat mat. Its even heat distribution promotes healthy growth and well-being.' },

    // Filtration (33-40)
    { id: 33, name: 'HOB Filter 300L/h', category: 'Filtration', subcategory: 'HOB Filters', price: 720, rating: 4.4, img: 'https://down-ph.img.susercontent.com/file/ph-11134207-7qul6-ljtsd8v4dw27eb', description: 'Keep your small aquarium clean and healthy with this efficient HOB (Hang-On-Back) filter. Its compact design and easy maintenance make it a great choice for beginners.' },
    { id: 34, name: 'HOB Filter 500L/h', category: 'Filtration', subcategory: 'HOB Filters', price: 980, rating: 4.6, img: 'https://down-my.img.susercontent.com/file/sg-11134202-22120-c9eav57s7jkvcd', description: 'Maintain crystal-clear water in your medium-sized aquarium with this powerful HOB filter. Its high flow rate and multi-stage filtration ensure a healthy aquatic environment.' },
    { id: 35, name: 'Canister Filter 800L/h', category: 'Filtration', subcategory: 'Canister Filters', price: 2990, rating: 4.7, img: 'https://th.bing.com/th/id/R.357985bd17d9869bce34e112f048ff82?rik=XjQusk9VSS9cWw&riu=http%3a%2f%2fwww.fishyph.com%2fcdn%2fshop%2fproducts%2fSunsun-302.jpg%3fv%3d1658209078&ehk=3bHrZSuvMzXmUB2iw5nKiILobMHxKPQnDX2kU4lsU%3d&risl=&pid=ImgRaw&r=0', description: 'Provide superior filtration for your large aquarium with this canister filter. Its large capacity and advanced features ensure pristine water quality.' },
    { id: 36, name: 'Canister Filter 1200L/h', category: 'Filtration', subcategory: 'Canister Filters', price: 4590, rating: 4.8, img: 'https://th.bing.com/th/id/OIP.iE7i2L49_PKObpgniaT8egHaHa?o=7rm=3&rs=1&pid=ImgDetMain&o=7&rm=3', description: 'The ultimate filtration solution for your extra-large aquarium. This canister filter delivers exceptional performance and reliability for a thriving aquatic ecosystem.' },
    { id: 37, name: 'Sponge Filter (Double)', category: 'Filtration', subcategory: 'Sponge Filters', price: 350, rating: 4.5, img: 'https://tse1.mm.bing.net/th/id/OIP.tp-FSvJr1vW3EAHXXdvR2AHaHa?rs=1&pid=ImgDetMain&o=7&rm=3', description: 'A simple and effective filtration solution for small aquariums and breeding tanks. This sponge filter provides mechanical and biological filtration for a healthy environment.' },
    { id: 38, name: 'Bio Media Rings 1kg', category: 'Filtration', subcategory: 'Media', price: 480, rating: 4.7, img: 'https://th.bing.com/th/id/OIP.1VlcUFmIsqG28Y2VkYgyFAHaE8?o=7rm=3&rs=1&pid=ImgDetMain&o=7&rm=3', description: 'Enhance the biological filtration in your aquarium or pond with these bio media rings. Their porous surface provides a large area for beneficial bacteria to colonize.' },
    { id: 39, name: 'Activated Carbon 500g', category: 'Filtration', subcategory: 'Media', price: 420, rating: 4.6, img: 'https://th.bing.com/th/id/OIP.dRZrvuYqJ55q7pA1m8X9YgHaGy?o=7rm=3&rs=1&pid=ImgDetMain&o=7&rm=3', description: 'Remove impurities and odors from your aquarium water with this activated carbon. It helps maintain crystal-clear water and a healthy environment for your fish.' },
    { id: 40, name: 'Purigen‑type Resin 100ml', category: 'Filtration', subcategory: 'Media', price: 650, rating: 4.7, img: 'https://aquaticarts.com/cdn/shop/products/MyPost_620x.png?v=1590157142', description: 'Achieve exceptional water clarity in your aquarium with this Purigen-type resin. It removes organic waste and pollutants, resulting in pristine water quality.' },

    // Extras (41-45)
    { id: 41, name: 'Aquascaping Tweezers', category: 'Aquarium Supplies', subcategory: 'Water Care', price: 290, rating: 4.5, img: 'https://tse4.mm.bing.net/th/id/OIP.utW03V-TgnM8-UihESgYAwHaHa?rs=1&pid=ImgDetMain&o=7&rm=3', description: 'Precisely position plants and decorations in your aquarium with these aquascaping tweezers. Their long reach and fine tips make planting a breeze.' },
    { id: 42, name: 'Driftwood Branch (S)', category: 'Terrarium Supplies', subcategory: 'Hardscape', price: 240, rating: 4.4, img: 'https://i.etsystatic.com/14505843/r/il/01ceaf/2750707442/il_794xN.2750707442_atw7.jpg', description: 'Add a natural and rustic touch to your terrarium with this small driftwood branch. Its weathered texture and unique shape create a captivating focal point.' },
    { id: 43, name: 'Floating Feeding Ring', category: 'Aquarium Supplies', subcategory: 'Water Care', price: 180, rating: 4.2, img: 'https://i5.walmartimages.com/seo/8-Pcs-Fish-Feeding-Rings-Floating-Fish-Feeder-Rings-Fish-Feeding-Circles-Fish-Tank-Fish-Feeders_2d7192d6-5730-43f9-894b-da4b3e9a9873.010b32a60ed7b64ad0d224654df52704.jpeg', description: 'Keep your aquarium clean and organized with this floating feeding ring. It prevents food from spreading and helps maintain water quality.' },
    { id: 44, name: 'Plant Fertilizer 250ml', category: 'Plants', subcategory: 'Aquarium Plants', price: 390, rating: 4.5, img: 'https://www.whitlynaquatics.com/cdn/shop/files/DennerlePlantCareNPK250ml.webp?v=1721423996&width=1080', description: 'Promote lush and vibrant plant growth in your aquarium with this plant fertilizer. Its balanced formula provides essential nutrients for healthy foliage.' },
    { id: 45, name: 'CO₂ Diffuser Nano', category: 'Aquarium Supplies', subcategory: 'Water Care', price: 520, rating: 4.6, img: 'https://akva-prekes.lt/wp-content/uploads/chihiros-nano-co2-diffuser-tiny-dyfuzor-co2-akrylowy.jpg', description: 'Enhance plant growth in your high-tech aquarium with this CO₂ diffuser. Its fine bubbles ensure efficient CO₂ dissolution for a thriving aquatic garden.' },
];

const PRESETS = [
    { id: 'preset1', name: 'Zen Nano Aquascape', price: 4990, rating: 4.9, img: 'https://i.pinimg.com/736x/1a/6c/72/1a6c72f50f0ca0c8086ee39b5d749530.jpg', includes: [1, 27, 4, 17, 23, 33] },
    { id: 'preset2', name: 'Tropical 60cm Planted', price: 11990, rating: 4.8, img: 'https://i.pinimg.com/736x/a9/e7/26/a9e7266a99bee394d5b565206a000c74.jpg', includes: [2, 26, 5, 18, 19, 35, 38, 44] },
    { id: 'preset3', name: 'Mossy Terrarium Set', price: 3290, rating: 4.7, img: 'https://tse4.mm.bing.net/th/id/OIP.-Z7w8W_yEXPJaB6bUuWGpgHaHa?rs=1&pid=ImgDetMain&o=7&rm=3', includes: [9, 23, 24, 13, 11, 15] }
];

// ---------- State & Helpers ----------
const state = {
    cart: [],
    wishlist: [], // New state for wishlist items
    get subtotal() { return this.cart.reduce((s, i) => s + i.price * i.qty, 0); },
};

const $ = sel => document.querySelector(sel);
const $$ = sel => Array.from(document.querySelectorAll(sel));
const money = v => `₱${v.toFixed(2)}`;

let sessionInfo = window.AQUATERRA_SESSION || { loggedIn: false, guest: false };

function guestGuard(actionDescription) {
    if (sessionInfo && sessionInfo.guest) {
        alert(`Please log in to ${actionDescription}. Guest browsing is limited to viewing products.`);
        return true;
    }
    return false;
}

function saveCart() {
    localStorage.setItem('aquaterra.cart', JSON.stringify(state.cart));
    updateCartUI();
}

function saveWishlist() {
    localStorage.setItem('aquaterra.wishlist', JSON.stringify(state.wishlist));
    updateWishlistUI();
}

function addToCart(product, qty = 1) {
    if (guestGuard('add items to your cart')) {
        return;
    }
    const found = state.cart.find(i => i.id === product.id);
    if (found) {
        found.qty += qty;
    } else {
        state.cart.push({ ...product, qty });
    }
    saveCart();
    // cute feedback
    $('#openCart')?.classList.add('pulse');
    setTimeout(() => $('#openCart')?.classList.remove('pulse'), 400);
}

function removeFromCart(id) {
    state.cart = state.cart.filter(i => i.id !== id);
    saveCart();
}

function changeQty(id, delta) {
    const item = state.cart.find(i => i.id === id);
    if (!item) return;
    item.qty = Math.max(1, item.qty + delta);
    saveCart();
}

// New Wishlist Functions
function addToWishlist(product) {
    if (guestGuard('manage your wishlist')) {
        return;
    }
    const found = state.wishlist.find(item => item.id === product.id);
    if (!found) {
        state.wishlist.push(product);
        saveWishlist();
        // Visual feedback
        const wishlistBtn = $('#wishlistBtn');
        wishlistBtn?.classList.add('pulse');
        setTimeout(() => wishlistBtn?.classList.remove('pulse'), 400);
    }
}

function removeFromWishlist(id) {
    state.wishlist = state.wishlist.filter(item => item.id !== id);
    saveWishlist();
}

// ---------- Renderers ----------
function renderCategoryFilters() {
    const catSel = $('#category');
    const subSel = $('#subcategory');
    if (!catSel || !subSel) return;

    catSel.innerHTML = '<option value="">All Categories</option>' + Object.keys(CATEGORIES).map(c => `<option>${c}</option>`).join('');
    subSel.innerHTML = '<option value="">All Subcategories</option>';

    catSel.addEventListener('change', () => {
        const cat = catSel.value;
        if (!cat) {
            subSel.innerHTML = '<option value="">All Subcategories</option>';
            filterAndRenderProducts();
            return;
        }
        subSel.innerHTML = '<option value="">All Subcategories</option>' + CATEGORIES[cat].map(sc => `<option>${sc}</option>`).join('');
        filterAndRenderProducts();
    });
    subSel.addEventListener('change', filterAndRenderProducts);
}

function productCard(p) {
    const isWishlisted = state.wishlist.some(item => item.id === p.id);
    // SVG for an unfilled heart
    const unfilledHeart = `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-heart"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>`;
    // SVG for a filled red heart
    const filledHeart = `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="#dc3545" stroke="#dc3545" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-heart"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>`;
    const heartIcon = isWishlisted ? filledHeart : unfilledHeart;

    return `
        <div class="card product">
            <div style="position:relative">
                <span class="badge">${p.category}</span>
                <img class="thumb" alt="${p.name}" src="${p.img}">
                <button class="wishlist-btn icon-btn" data-wishlist-toggle="${p.id}" style="position:absolute; top:8px; right:8px; background:rgba(255,255,255,0.7); border-radius:50%; width:36px; height:36px; display:flex; align-items:center; justify-content:center; border:none; cursor:pointer; backdrop-filter:blur(3px);">
                   ${heartIcon}
                </button>
            </div>
            <div class="info">
                <strong>${p.name}</strong>
                <div style="display:flex; justify-content:space-between; align-items:center; margin:6px 0">
                    <span class="price">${money(p.price)}</span>
                    <span class="stars">${'★'.repeat(Math.round(p.rating))}<span style="opacity:.4">${'★'.repeat(5 - Math.round(p.rating))}</span></span>
                </div>
                <div class="actions" style="display:flex; gap:8px">
                    <button class="btn" data-add="${p.id}">Add to Cart</button>
                    <a href="product-details.php?id=${p.id}" class="btn outline">View</a>
                </div>
            </div>
        </div>`;
}

function renderProducts(list) {
    const grid = $('#productGrid');
    if (!grid) return;

    grid.innerHTML = list.map(productCard).join('');

    grid.querySelectorAll('[data-add]').forEach(btn => {
        btn.addEventListener('click', () => {
            const id = +btn.getAttribute('data-add');
            const p = PRODUCTS.find(x => x.id === id);
            if (p) addToCart(p, 1);
        });
    });

    grid.querySelectorAll('[data-wishlist-toggle]').forEach(btn => {
        btn.addEventListener('click', () => {
            const id = +btn.getAttribute('data-wishlist-toggle');
            const product = PRODUCTS.find(x => x.id === id);
            if (product) {
                const isWishlisted = state.wishlist.some(item => item.id === product.id);
                if (isWishlisted) {
                    removeFromWishlist(id);
                } else {
                    addToWishlist(product);
                }
                filterAndRenderProducts(); // Re-render to update heart icon
            }
        });
    });

    grid.querySelectorAll('[data-view]').forEach(btn => {
        btn.addEventListener('click', () => {
            const id = +btn.getAttribute('data-view');
            const p = PRODUCTS.find(x => x.id === id);
            if (p) showProductDetails(p);
        });
    });
}

function showProductDetails(product) {
    const productDetailsBody = $('#productDetailsBody');
    if (!productDetailsBody) return;

    const isWishlisted = state.wishlist.some(item => item.id === product.id);
    // SVG for an unfilled heart
    const unfilledHeart = `<svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-heart"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>`;
    // SVG for a filled red heart
    const filledHeart = `<svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 24 24" fill="#dc3545" stroke="#dc3545" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-heart"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>`;
    const heartIcon = isWishlisted ? filledHeart : unfilledHeart;

    productDetailsBody.innerHTML = `
        <h2 class="text-2xl font-bold mb-2">${product.name}</h2>
        <div style="position:relative">
          <img src="${product.img}" alt="${product.name}" class="w-full h-auto rounded-lg mb-4">
          <button class="wishlist-btn icon-btn" data-wishlist-toggle="${product.id}" style="position:absolute; top:8px; right:8px; background:rgba(255,255,255,0.7); border-radius:50%; width:44px; height:44px; display:flex; align-items:center; justify-content:center; border:none; cursor:pointer; backdrop-filter:blur(3px);">
            ${heartIcon}
          </button>
        </div>
        <p class="text-lg font-semibold text-blue-600 mb-2">${money(product.price)}</p>
        <div class="flex items-center mb-4">
            <span class="stars text-yellow-400 text-xl">${'★'.repeat(Math.round(product.rating))}</span>
            <span class="text-gray-500 ml-2">(${product.rating} rating)</span>
        </div>
        <p class="text-gray-700">${product.description}</p>
        <button class="btn w-full mt-4" data-add="${product.id}">Add to Cart</button>
    `;
    $('#productDetailsModal')?.classList.remove('hidden');

    // Update the heart icon dynamically after toggle
    productDetailsBody.querySelector('[data-wishlist-toggle]').addEventListener('click', () => {
        const isCurrentlyWishlisted = state.wishlist.some(item => item.id === product.id);
        if (isCurrentlyWishlisted) {
            removeFromWishlist(product.id);
        } else {
            addToWishlist(product);
        }
        // Re-render the heart icon after state change
        const updatedHeartIcon = state.wishlist.some(item => item.id === product.id) ? filledHeart : unfilledHeart;
        productDetailsBody.querySelector('[data-wishlist-toggle]').innerHTML = updatedHeartIcon;
    });

    productDetailsBody.querySelector('[data-add]').addEventListener('click', (e) => {
        const id = +e.target.getAttribute('data-add');
        const p = PRODUCTS.find(x => x.id === id);
        if (p) {
            addToCart(p, 1);
            $('#productDetailsModal')?.classList.add('hidden');
        }
    });

    $('#closeProductDetails')?.addEventListener('click', () => {
        $('#productDetailsModal')?.classList.add('hidden');
    });
}

function filterAndRenderProducts() {
    const q = $('#search')?.value.trim().toLowerCase();
    const cat = $('#category')?.value;
    const sub = $('#subcategory')?.value;
    const sort = $('#sort')?.value;

    let list = PRODUCTS.filter(p => (
        (!cat || p.category === cat) && (!sub || p.subcategory === sub) && (!q || (p.name + p.category + p.subcategory).toLowerCase().includes(q))
    ));

    const by = {
        'price-asc': (a, b) => a.price - b.price,
        'price-desc': (a, b) => b.price - a.price,
        'name-asc': (a, b) => a.name.localeCompare(b.name),
        'name-desc': (a, b) => b.name.localeCompare(a.name),
        'rating-desc': (a, b) => b.rating - a.rating,
    }[sort];
    if (by) list = list.slice().sort(by);

    renderProducts(list);
}

function renderPresets() {
    const grid = $('#presetGrid');
    if (!grid) return;
    grid.innerHTML = PRESETS.map(p => `
        <div class="card product">
            <div style="position:relative">
                <span class="badge">Preset</span>
                <img class="thumb" alt="${p.name}" src="${p.img}">
            </div>
            <div class="info">
                <strong>${p.name}</strong>
                <div style="display:flex; justify-content:space-between; align-items:center; margin:6px 0">
                    <span class="price">${money(p.price)}</span>
                    <span class="stars">${'★'.repeat(Math.round(p.rating))}<span style="opacity:.4">${'★'.repeat(5 - Math.round(p.rating))}</span></span>
                </div>
                <p style="opacity:.8; font-size:.9rem">Includes ${p.includes.length} items</p>
                <div class="actions" style="display:flex; gap:8px">
                    <button class="btn" data-bundle="${p.id}">Add Bundle</button>
                    <button class="btn outline" data-view="${p.id}">See items</button>
                </div>
            </div>
        </div>
    `).join('');

    grid.querySelectorAll('[data-bundle]').forEach(btn => {
        btn.addEventListener('click', () => {
            const id = btn.getAttribute('data-bundle');
            const preset = PRESETS.find(x => x.id === id);
            preset.includes.forEach(pid => addToCart(PRODUCTS.find(p => p.id === pid), 1));
        });
    });

    grid.querySelectorAll('[data-view]').forEach(btn => {
        btn.addEventListener('click', () => {
            const id = btn.getAttribute('data-view');
            const preset = PRESETS.find(x => x.id === id);
            showBundleItems(preset);
        });
    });
}

function showBundleItems(preset) {
    const bundleDetailsBody = $('#bundle-details-body');
    if (!bundleDetailsBody) return;

    bundleDetailsBody.innerHTML = `
        <h2 id="bundle-modal-title">${preset.name}</h2>
        
        <div class="bundle-price-section">
            <p>Bundle Price:</p>
            <p class="price">${money(preset.price)}</p>
        </div>

        <h4>Includes:</h4>
        
        <ul>
            ${preset.includes.map(pid => {
                const product = PRODUCTS.find(p => p.id === pid);
                return product ? `<li class="bundle-product-item">
                                <div class="item-details">
                                    <img src="${product.img}" alt="${product.name}" class="bundle-item-image">
                                    <span>${product.name}</span>
                                </div>
                                <span>${money(product.price)}</span>
                            </li>` : '';
            }).join('')}
        </ul>
        <button class="btn add-bundle-to-cart-btn" data-bundle-add="${preset.id}">Add Bundle to Cart</button>
    `;

    $('#bundleModal')?.classList.remove('hidden');

    const addButton = bundleDetailsBody.querySelector('[data-bundle-add]');
    if (addButton) {
        addButton.addEventListener('click', () => {
            const id = addButton.getAttribute('data-bundle-add');
            const clickedPreset = PRESETS.find(x => x.id === id);
            if (clickedPreset) {
                clickedPreset.includes.forEach(pid => addToCart(PRODUCTS.find(p => p.id === pid), 1));
                $('#bundleModal')?.classList.add('hidden');
            }
        });
    }

    $('#closeBundleModal')?.addEventListener('click', () => {
        $('#bundleModal')?.classList.add('hidden');
    });
}

function updateCartUI() {
    const cartCountEl = $('#cartCount');
    const cartSubtotalEl = $('#cartSubtotal');
    const listEl = $('#cartItems');

    if (!cartCountEl || !cartSubtotalEl || !listEl) return;

    // Count unique products for the cart badge
    cartCountEl.textContent = state.cart.length;

    // Calculate subtotal
    const subtotal = state.cart.reduce((s, i) => s + i.price * i.qty, 0);
    cartSubtotalEl.textContent = money(subtotal);

    if (state.cart.length === 0) {
        listEl.innerHTML = '<p style="opacity:.7; padding:10px">Your cart is empty.</p>';
        return;
    }

    listEl.innerHTML = state.cart.map(i => `
        <div class="cart-item">
            <img src="${i.img}" alt="${i.name}" style="width:64px; height:64px; object-fit:cover; border-radius:12px">
            <div>
                <strong>${i.name}</strong>
                <div style="opacity:.7; font-size:.9rem">${i.category} • ${i.subcategory}</div>
                <div class="qty" style="margin-top:6px">
                    <button data-dec="${i.id}" aria-label="Decrease quantity">−</button>
                    <span>${i.qty}</span>
                    <button data-inc="${i.id}" aria-label="Increase quantity">+</button>
                </div>
            </div>
            <div style="display:flex; flex-direction:column; align-items:end; gap:8px">
                <div class="price">${money(i.price * i.qty)}</div>
                <button class="icon-btn" data-remove="${i.id}" title="Remove">🗑️</button>
            </div>
        </div>
    `).join('');

    // Attach event listeners
    listEl.querySelectorAll('[data-inc]').forEach(b => {
        b.addEventListener('click', () => changeQty(+b.getAttribute('data-inc'), +1));
    });
    listEl.querySelectorAll('[data-dec]').forEach(b => {
        b.addEventListener('click', () => changeQty(+b.getAttribute('data-dec'), -1));
    });
    listEl.querySelectorAll('[data-remove]').forEach(b => {
        b.addEventListener('click', () => removeFromCart(+b.getAttribute('data-remove')));
    });

    renderCheckoutSummary?.();
}

function renderCheckoutSummary() {
    const wrap = $('#checkoutItems');
    const sumSubtotalEl = $('#sumSubtotal');
    const sumShippingEl = $('#sumShipping');
    const sumDiscountEl = $('#sumDiscount');
    const sumTotalEl = $('#sumTotal');

    if (!wrap || !sumSubtotalEl || !sumShippingEl || !sumDiscountEl || !sumTotalEl) return;

    if (state.cart.length === 0) {
        wrap.innerHTML = '<p style="opacity:.7">Your cart is empty. Add items from the Products page.</p>';
    } else {
        wrap.innerHTML = state.cart.map(i => `
            <div class="cart-item" style="grid-template-columns:64px 1fr auto">
                <img src="${i.img}" alt="${i.name}" style="width:64px; height:64px; object-fit:cover; border-radius:12px">
                <div>
                    <strong>${i.name}</strong>
                    <div style="opacity:.7; font-size:.9rem">${i.qty} × ${money(i.price)}</div>
                </div>
                <div class="price">${money(i.price * i.qty)}</div>
            </div>
        `).join('');
    }

    const subtotal = state.subtotal;
    const shipping = subtotal > 3000 || subtotal === 0 ? 0 : 150;
    const discount = subtotal >= 7000 ? subtotal * 0.05 : 0;
    const total = Math.max(0, subtotal + shipping - discount);

    sumSubtotalEl.textContent = money(subtotal);
    sumShippingEl.textContent = money(shipping);
    sumDiscountEl.textContent = (discount ? '– ' : ' ') + money(discount);
    sumTotalEl.textContent = money(total);
}

// New Wishlist Renderer
function renderWishlistUI() {
    const wishlistItemsContainer = $('#wishlistItems');
    const wishlistCountSpan = $('#wishlistCount');

    if (!wishlistItemsContainer || !wishlistCountSpan) return;

    wishlistCountSpan.textContent = state.wishlist.length;

    if (state.wishlist.length === 0) {
        wishlistItemsContainer.innerHTML = '<p style="text-align:center; padding:20px;">Your wishlist is empty.</p>';
    } else {
        wishlistItemsContainer.innerHTML = state.wishlist.map(item => `
            <div class="wishlist-item" style="display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid #eee; padding:12px 0;">
                <div style="display:flex; align-items:center; gap:12px">
                    <img src="${item.img}" alt="${item.name}" style="width:80px; height:80px; border-radius:8px; object-fit:cover">
                    <div>
                        <h4 style="margin:0; font-size:1rem">${item.name}</h4>
                        <p style="margin:4px 0; color:#555">₱${item.price.toFixed(2)}</p>
                    </div>
                </div>
                <div style="display:flex; gap:10px">
                    <button class="btn add-to-cart" data-id="${item.id}" style="background:var(--blue); color:#fff">Add to Cart</button>
                    <button class="btn remove-item" data-id="${item.id}" style="background:#dc3545; color:#fff">Remove</button>
                </div>
            </div>
        `).join('');
    }

    wishlistItemsContainer.querySelectorAll('.add-to-cart').forEach(btn => {
        btn.addEventListener('click', () => {
            if (guestGuard('add items to your cart')) {
                return;
            }
            const id = +btn.dataset.id;
            const product = PRODUCTS.find(p => p.id === id);
            if (product) {
                addToCart(product);
                // Optional: Remove from wishlist after adding to cart
                removeFromWishlist(id);
            }
        });
    });

    wishlistItemsContainer.querySelectorAll('.remove-item').forEach(btn => {
        btn.addEventListener('click', () => {
            const id = +btn.dataset.id;
            removeFromWishlist(id);
        });
    });
}

function updateWishlistUI() {
    const wishlistCountSpan = $('#wishlistCount');
    if (wishlistCountSpan) {
        wishlistCountSpan.textContent = state.wishlist.length;
    }
    // Only render the full list if we are on the correct page
    if (document.getElementById('wishlistItems')) {
        renderWishlistUI();
    }
}

function enforceGuestReadOnly() {
    if (!sessionInfo || !sessionInfo.guest) {
        return;
    }
    state.cart = [];
    state.wishlist = [];
    localStorage.removeItem('aquaterra.cart');
    localStorage.removeItem('aquaterra.wishlist');
    updateCartUI();
    updateWishlistUI();

    const checkoutLink = document.getElementById('checkoutLink');
    if (checkoutLink) {
        checkoutLink.setAttribute('data-guest-disabled', 'true');
    }
    const placeOrderBtn = document.getElementById('placeOrder');
    if (placeOrderBtn) {
        placeOrderBtn.setAttribute('data-guest-disabled', 'true');
    }
}

// Main script entry point
document.addEventListener('DOMContentLoaded', () => {
    // Load state from localStorage
    state.cart = JSON.parse(localStorage.getItem('aquaterra.cart') || '[]');
    state.wishlist = JSON.parse(localStorage.getItem('aquaterra.wishlist') || '[]');

    if (sessionInfo && sessionInfo.guest) {
        enforceGuestReadOnly();
    }

    // Event listeners for mobile menu and cart panel
    const mobileMenuBtn = document.getElementById('mobileMenu');
    const mobileNav = document.getElementById('mobileNav');
    mobileMenuBtn?.addEventListener('click', () => {
        mobileNav.classList.toggle('hidden');
    });

    const openCartBtn = document.getElementById('openCart');
    const closeCartBtn = document.getElementById('closeCart');
    const cartPanel = document.getElementById('cartPanel');
    openCartBtn?.addEventListener('click', () => {
        cartPanel.setAttribute('aria-hidden', 'false');
    });
    closeCartBtn?.addEventListener('click', () => {
        cartPanel.setAttribute('aria-hidden', 'true');
    });

    // Render initial content
    renderCategoryFilters();
    renderPresets();
    updateCartUI();
    updateWishlistUI();

    // Initial render of products with no filters
    filterAndRenderProducts();

    // Add event listeners for the search input and sort dropdown
    const searchInput = $('#search');
    const sortSelect = $('#sort');

    if (searchInput) {
        searchInput.addEventListener('input', filterAndRenderProducts);
    }

    if (sortSelect) {
        sortSelect.addEventListener('change', filterAndRenderProducts);
    }

    // Event listeners for the sliding cart panel
    $('#openCart')?.addEventListener('click', () => {
        $('#cartPanel')?.setAttribute('aria-hidden', 'false');
    });
    $('#closeCart')?.addEventListener('click', () => {
        $('#cartPanel')?.setAttribute('aria-hidden', 'true');
    });

    // Enhance header actions: show profile when logged in; for guest, keep Login visible and add Sign Up
    fetch('auth/session.php', { credentials: 'same-origin' })
        .then(r => r.json())
        .then(s => {
            sessionInfo = {
                loggedIn: !!s.loggedIn,
                guest: !!s.guest
            };
            window.AQUATERRA_SESSION = sessionInfo;

            if (sessionInfo.guest) {
                enforceGuestReadOnly();
            }

            const loginBtn = document.getElementById('loginBtn');
            const actions = document.querySelector('.actions');
            if (!actions) {
                return;
            }

            if (sessionInfo.loggedIn) {
                if (loginBtn) loginBtn.style.display = 'none';
                if (!document.getElementById('profileLink')) {
                    const a = document.createElement('a');
                    a.href = 'profile.php';
                    a.id = 'profileLink';
                    a.className = 'icon-btn';
                    a.title = 'My Profile';
                    a.setAttribute('aria-label', 'My Profile');
                    a.textContent = 'Profile';
                    actions.appendChild(a);
                }
            } else if (sessionInfo.guest) {
                if (loginBtn) loginBtn.style.display = ''; // ensure visible
                // Add Sign Up button
                if (!document.getElementById('signupLink')) {
                    const su = document.createElement('a');
                    su.href = 'signup.php';
                    su.id = 'signupLink';
                    su.className = 'icon-btn';
                    su.title = 'Sign Up';
                    su.setAttribute('aria-label', 'Sign Up');
                    su.textContent = 'Sign Up';
                    actions.appendChild(su);
                }
                if (!document.getElementById('guestChip')) {
                    const span = document.createElement('span');
                    span.id = 'guestChip';
                    span.className = 'chip';
                    span.textContent = 'Guest';
                    actions.appendChild(span);
                }
            }
        }).catch(()=>{});
});

function renderCheckoutSummary(){
  const wrap = $('#checkoutItems');
  const sumSubtotalEl = $('#sumSubtotal');
  const sumShippingEl = $('#sumShipping');
  const sumDiscountEl = $('#sumDiscount');
  const sumTotalEl = $('#sumTotal');

  if(!wrap || !sumSubtotalEl || !sumShippingEl || !sumDiscountEl || !sumTotalEl) return;

  if(state.cart.length===0){
    wrap.innerHTML = '<p style="opacity:.7">Your cart is empty. Add items from the Products page.</p>';
  } else {
    wrap.innerHTML = state.cart.map(i=>`
      <div class="cart-item" style="grid-template-columns:64px 1fr auto">
        <img src="${i.img}" alt="${i.name}" style="width:64px; height:64px; object-fit:cover; border-radius:12px">
        <div>
          <strong>${i.name}</strong>
          <div style="opacity:.7; font-size:.9rem">${i.qty} × ${money(i.price)}</div>
        </div>
        <div class="price">${money(i.price * i.qty)}</div>
      </div>
    `).join('');
  }

  const subtotal = state.subtotal;
  const shipping = subtotal > 3000 || subtotal === 0 ? 0 : 150; 
  const discount = subtotal >= 7000 ? subtotal * 0.05 : 0; 
  const total = Math.max(0, subtotal + shipping - discount);

  sumSubtotalEl.textContent = money(subtotal);
  sumShippingEl.textContent = money(shipping);
  sumDiscountEl.textContent = (discount ? '– ' : ' ') + money(discount);
  sumTotalEl.textContent = money(total);
}

function showRouteFromHash(){
  const id = (location.hash || '#home').replace('#','');
  $$('.route').forEach(r => r.classList.remove('active'));
  const page = document.getElementById(id) || $('#home');
  page?.classList.add('active');

  $('#mobileNav')?.classList.add('hidden');

  if(id==='checkout'){ renderCheckoutSummary(); }

  window.scrollTo({top:0, behavior:'smooth'});
}

const slidesEl = $('#slides');
const dotsEl = $('#dots');
let currentSlide = 0;

function buildDots(){
  if (!slidesEl || !dotsEl) return;
  const total = slidesEl.children.length;
  dotsEl.innerHTML = Array.from({length: total}, (_,i)=>`<div class="dot${i===0?' active':''}" data-dot="${i}"></div>`).join('');
  dotsEl.querySelectorAll('[data-dot]').forEach(d=>{
    d.addEventListener('click', ()=> goToSlide(+d.getAttribute('data-dot')));
  });
}

function goToSlide(i){
  if (!slidesEl || !dotsEl) return;
  const total = slidesEl.children.length;
  currentSlide = (i + total) % total;
  slidesEl.style.transform = `translateX(-${currentSlide * 100}%)`;
  dotsEl.querySelectorAll('.dot').forEach((d,idx)=>{
    d.classList.toggle('active', idx===currentSlide);
  });
}

let slideTimer;
function startCarousel(){
  if (!slidesEl) return;
  clearInterval(slideTimer);
  slideTimer = setInterval(()=> goToSlide(currentSlide+1), 5000);
}

const io = new IntersectionObserver((entries)=>{
  entries.forEach(e=>{
    if(e.isIntersecting){
      e.target.classList.add('shown');
      io.unobserve(e.target);
    }
  })
}, {threshold:.12});

function armReveals(){
  $$('.reveal').forEach(el=> io.observe(el));
}

// ** NEW FUNCTION TO RENDER THE PRODUCT ON THE DETAILS PAGE **
function renderProductDetails() {
  const urlParams = new URLSearchParams(window.location.search);
  const productId = urlParams.get('id');
  const product = PRODUCTS.find(p => p.id === parseInt(productId));

  const detailsBody = $('#details-body');
  if (!detailsBody) return;

  if (product) {
    detailsBody.innerHTML = `
      <div class="details-left">
        <h2 class="product-title">${product.name}</h2>
        <img src="${product.img}" alt="${product.name}" class="product-image">
      </div>
      <div class="details-right">
        <div class="product-details">
          <p><strong>Category:</strong> ${product.category}</p>
          <p><strong>Subcategory:</strong> ${product.subcategory}</p>
          <p><strong>Rating:</strong> 
            <span class="stars">
              ${'★'.repeat(Math.round(product.rating))}
              <span style="opacity:.4">${'★'.repeat(5 - Math.round(product.rating))}</span>
            </span>
          </p>
          <p><strong>Description:</strong> ${product.description || "No description available."}</p>
          <p class="price"><strong>Price:</strong> ${money(product.price)}</p>
          <div class="quantity-selector">
            <label for="qty"><strong>Quantity:</strong></label>
            <input type="number" id="qty" value="1" min="1">
          </div>
          <div class="add-to-cart-container">
            <button class="btn" id="addToCartBtn">Add to Cart</button>
          </div>
        </div>
      </div>
    `;

    $('#addToCartBtn')?.addEventListener('click', () => {
      const qtyInput = $('#qty');
      const qty = parseInt(qtyInput.value);
      addToCart(product, qty);
    });
  } else {
    detailsBody.innerHTML = '<p>Product not found.</p>';
  }
}

function setupEventListeners() {
  $('#mobileMenu')?.addEventListener('click', ()=>{
    $('#mobileNav')?.classList.toggle('hidden');
  });

  $('#openCart')?.addEventListener('click', ()=>{
    $('#cartPanel')?.classList.add('open');
    $('#cartPanel')?.setAttribute('aria-hidden','false');
  });
  $('#closeCart')?.addEventListener('click', ()=>{
    $('#cartPanel')?.classList.remove('open');
    $('#cartPanel')?.setAttribute('aria-hidden','true');
  });
  $('#toCheckout')?.addEventListener('click', ()=>{
    $('#cartPanel')?.classList.remove('open');
    $('#cartPanel')?.setAttribute('aria-hidden','true');
  });

  $('#newsletter')?.addEventListener('submit', (e)=>{
    e.preventDefault();
    alert('Thanks for subscribing! 🐠 You’ll receive updates and care tips soon.');
    e.target.reset();
  });

  $('#contactForm')?.addEventListener('submit', (e)=>{
    e.preventDefault();
    alert('Message sent! We’ll get back to you within 24 hours. 💬');
    e.target.reset();
  });
  
  if ($('#search')) $('#search').addEventListener('input', filterAndRenderProducts);
  if ($('#sort')) $('#sort').addEventListener('change', filterAndRenderProducts);
  
  $('#placeOrder')?.addEventListener('click', ()=>{
    if (guestGuard('place orders')) {
      return;
    }
    const name = $('#shipName')?.value.trim();
    const phone = $('#shipPhone')?.value.trim();
    const email = $('#shipEmail')?.value.trim();
    const city = $('#shipCity')?.value.trim();
    const address = $('#shipAddress')?.value.trim();

    if(state.cart.length===0){
      alert('Your cart is empty.');
      return;
    }
    if(!name || !phone || !email || !city || !address){
      alert('Please fill in your shipping details.');
      return;
    }

    const orderId = 'AT-' + Math.floor(Math.random()*899999+100000);
    alert(`Order placed! 🎉\n\nOrder #${orderId}\nWe emailed a confirmation to ${email}.`);

    state.cart = [];
    saveCart();
    renderCheckoutSummary();
    location.hash = '#home';
  });
}

function initialize() {
  const savedCart = JSON.parse(localStorage.getItem('aquaterra.cart') || '[]');
  if (savedCart.length > 0) {
    state.cart = savedCart;
  }
  
  updateCartUI();
  
  // Check the current page to decide what to render
  const isProductDetailsPage = window.location.pathname.endsWith('product-details.php');
  const isProductsPage = window.location.pathname.endsWith('products.php');
  const isHomePage = window.location.pathname.endsWith('index.php') || window.location.pathname === '/' || window.location.pathname.endsWith('/');
  
  if (isProductDetailsPage) {
    renderProductDetails();
  } else if (isProductsPage) {
    renderCategoryFilters();
    filterAndRenderProducts();
  } else if (isHomePage) {
    if ($('#slides')) {
      renderPresets();
      buildDots();
      startCarousel();
    }
  }

  armReveals();
  setupEventListeners();
  showRouteFromHash();
}

window.addEventListener('hashchange', showRouteFromHash);
document.addEventListener('DOMContentLoaded', initialize);

