// site_settings.js
// Global logic for Theme, Language translation, and Currency conversion

const translations = {
  en: {
    back_home: "Back to Home",
    heading_title: "Find Your Perfect Sanctuary",
    heading_subtitle: "Review available boutique collections matching your search criteria below",
    dest_city: "Destination City",
    checkin_date: "Check-In Date",
    checkout_date: "Check-Out Date",
    stay_length: "Stay Length",
    view_details: "View Room Details",
    book_now: "Confirm & Book Now",
    login_to_reserve: "Login to Reserve Room",
    no_rooms_found: "No Available Rooms Found",
    modify_search: "Modify Search",
    free_wifi: "Free WiFi",
    ocean_side: "Ocean Side",
    butler_support: "Butler Support",
    nights_singular: "Night",
    nights_plural: "Nights",
    total_stay_price: "Total Stay Price:",
    for: "for",
    room_details: "Room Details",
    room_number: "Room Number",
    max_occupancy: "Max Occupancy",
    bed_config: "Bed Config",
    window_view: "Window View",
    room_size: "Room Size",
    amenities: "Amenities",
    description: "Description",
    reserve_now: "Reserve Now"
  },
  hi: {
    back_home: "मुखपृष्ठ पर वापस",
    heading_title: "अपना आदर्श अभयारण्य खोजें",
    heading_subtitle: "नीचे दिए गए अपने खोज मानदंडों से मेल खाने वाले उपलब्ध बुटीक संग्रहों की समीक्षा करें",
    dest_city: "गंतव्य शहर",
    checkin_date: "आगमन तिथि",
    checkout_date: "प्रस्थान तिथि",
    stay_length: "रुकने की अवधि",
    view_details: "कमरे का विवरण देखें",
    book_now: "पुष्टि करें और बुक करें",
    login_to_reserve: "आरक्षित करने के लिए लॉगिन करें",
    no_rooms_found: "कोई उपलब्ध कमरा नहीं मिला",
    modify_search: "खोज बदलें",
    free_wifi: "मुफ़्त वाई-फ़ाई",
    ocean_side: "समुद्र तट",
    butler_support: "बटलर सहायता",
    nights_singular: "रात",
    nights_plural: "रातें",
    total_stay_price: "कुल ठहरने की कीमत:",
    for: "के लिए",
    room_details: "कमरे का विवरण",
    room_number: "कमरा नंबर",
    max_occupancy: "अधिकतम रहने की क्षमता",
    bed_config: "बिस्तर विन्यास",
    window_view: "खिड़की का दृश्य",
    room_size: "कमरे का आकार",
    amenities: "सुविधाएँ",
    description: "विवरण",
    reserve_now: "अभी आरक्षित करें"
  },
  es: {
    back_home: "Volver a Inicio",
    heading_title: "Encuentre su Santuario Perfecto",
    heading_subtitle: "Revise las colecciones boutique disponibles que coincidan con sus criterios de búsqueda a continuación",
    dest_city: "Ciudad de Destino",
    checkin_date: "Fecha de Entrada",
    checkout_date: "Fecha de Salida",
    stay_length: "Duración de la Estancia",
    view_details: "Ver Detalles de la Habitación",
    book_now: "Confirmar y Reservar Ahora",
    login_to_reserve: "Iniciar Sesión para Reservar",
    no_rooms_found: "No se encontraron habitaciones disponibles",
    modify_search: "Modificar Búsqueda",
    free_wifi: "WiFi Gratis",
    ocean_side: "Lado del Océano",
    butler_support: "Soporte de Mayordomo",
    nights_singular: "Noche",
    nights_plural: "Noches",
    total_stay_price: "Precio Total de la Estancia:",
    for: "por",
    room_details: "Detalles de la Habitación",
    room_number: "Número de Habitación",
    max_occupancy: "Ocupación Máxima",
    bed_config: "Configuración de Cama",
    window_view: "Vista de Ventana",
    room_size: "Tamaño de Habitación",
    amenities: "Servicios",
    description: "Descripción",
    reserve_now: "Reservar Ahora"
  },
  fr: {
    back_home: "Retour à l'accueil",
    heading_title: "Trouvez Votre Sanctuaire Idéal",
    heading_subtitle: "Découvrez les collections de boutiques disponibles correspondant à vos critères de recherche ci-dessous",
    dest_city: "Ville de Destination",
    checkin_date: "Date d'Arrivée",
    checkout_date: "Date de Départ",
    stay_length: "Durée du Séjour",
    view_details: "Voir les Détails de la Chambre",
    book_now: "Confirmer & Réserver",
    login_to_reserve: "Connexion pour Réserver",
    no_rooms_found: "Aucune chambre disponible trouvée",
    modify_search: "Modifier la Recherche",
    free_wifi: "WiFi Gratuit",
    ocean_side: "Côté Océan",
    butler_support: "Service de Majordome",
    nights_singular: "Nuit",
    nights_plural: "Nuits",
    total_stay_price: "Prix Total du Séjour:",
    for: "pour",
    room_details: "Détails de la Chambre",
    room_number: "Numéro de Chambre",
    max_occupancy: "Ocupation Maximale",
    bed_config: "Configuration du Lit",
    window_view: "Vue de la Fenêtre",
    room_size: "Taille de la Chambre",
    amenities: "Équipements",
    description: "Description",
    reserve_now: "Réserver Maintenant"
  }
};

// 1. Language Toggle Logic
function changeLanguage(langCode) {
  const langNames = {
    en: 'English',
    hi: 'Hindi (हिन्दी)',
    es: 'Spanish (Español)',
    fr: 'French (Français)'
  };
  
  const label = document.getElementById('selected-lang-label');
  if (label) label.innerText = langNames[langCode] || 'English';

  document.querySelectorAll('[data-translate-key]').forEach(el => {
    const key = el.getAttribute('data-translate-key');
    if (translations[langCode] && translations[langCode][key]) {
      el.innerText = translations[langCode][key];
    }
  });

  document.querySelectorAll('.nights-label').forEach(el => {
    const nightsCount = parseInt(el.getAttribute('data-nights-count') || '1');
    const nightsText = nightsCount === 1 ? translations[langCode].nights_singular : translations[langCode].nights_plural;
    el.innerText = nightsText;
  });

  localStorage.setItem('selected_lang', langCode);
}

// 2. Currency Selection & Conversion Logic (Base database price is INR)
function changeCurrency(code, symbol, rate) {
  const label = document.getElementById('selected-currency-label');
  if (label) label.innerText = `${code} (${symbol})`;

  // Update room price badges
  document.querySelectorAll('.room-price-amount').forEach(el => {
    const baseVal = parseFloat(el.getAttribute('data-base-price'));
    const convertedVal = Math.round(baseVal * rate);
    el.innerText = `${symbol}${convertedVal.toLocaleString()}`;
  });

  // Update total stay prices
  document.querySelectorAll('.total-price-amount').forEach(el => {
    const baseVal = parseFloat(el.getAttribute('data-base-price'));
    const convertedVal = Math.round(baseVal * rate);
    el.innerText = `${symbol}${convertedVal.toLocaleString()}`;
  });

  localStorage.setItem('selected_currency', code);
  localStorage.setItem('selected_currency_symbol', symbol);
  localStorage.setItem('selected_currency_rate', rate);
}

// 3. Theme Selector Logic (Light / Dark Mode toggle)
function toggleTheme() {
  const body = document.querySelector('body');
  const icon = document.getElementById('theme-icon');
  
  const isLight = body.classList.toggle('light-theme');
  
  if (isLight) {
    if (icon) {
      icon.className = 'bi bi-moon-stars-fill';
    }
    localStorage.setItem('selected_theme', 'light');
  } else {
    if (icon) {
      icon.className = 'bi bi-sun-fill';
    }
    localStorage.setItem('selected_theme', 'dark');
  }
}

// 4. Initialization Logic
function initGlobalSettings() {
  // A. Initialize Theme
  const savedTheme = localStorage.getItem('selected_theme') || 'dark';
  const body = document.querySelector('body');
  const icon = document.getElementById('theme-icon');
  
  if (savedTheme === 'light') {
    body.classList.add('light-theme');
    if (icon) icon.className = 'bi bi-moon-stars-fill';
  } else {
    body.classList.remove('light-theme');
    if (icon) icon.className = 'bi bi-sun-fill';
  }

  // B. Initialize Language
  const savedLang = localStorage.getItem('selected_lang') || 'en';
  changeLanguage(savedLang);

  // C. Initialize Currency
  const savedCurrency = localStorage.getItem('selected_currency') || 'INR';
  const savedSymbol = localStorage.getItem('selected_currency_symbol') || '₹';
  const savedRate = parseFloat(localStorage.getItem('selected_currency_rate') || '1.0');
  changeCurrency(savedCurrency, savedSymbol, savedRate);
}

// Attach initial trigger
document.addEventListener('DOMContentLoaded', initGlobalSettings);
