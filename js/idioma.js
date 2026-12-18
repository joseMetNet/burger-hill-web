/* Burger Hill — cambio de idioma español / inglés.
   La página está escrita en español; este archivo cambia los textos fijos por su versión en inglés
   y avisa (evento "bhlang") para que los textos que se arman con JavaScript también cambien.
   La elección se guarda en el navegador. ?lang=en o ?lang=es en la dirección la fuerza. */
(function () {
  'use strict';
  var EN = {
    // Menú y botones
    'Pola BBC': 'BBC Beer', 'Deportes': 'Sports', 'Hijos': 'Kids', 'Vino': 'Wine', 'Música': 'Music', 'Reservar': 'Book',
    'Pedir ahora': 'Order now', 'Reservar mesa': 'Book a table',
    // Inicio
    'Bienvenidos a Burger Hill': 'Welcome to Burger Hill', 'El parche de': 'Where the crew', 'los amigos.': 'hangs out.',
    'Burgers, pola BBC, deportes en vivo pa’ que compartas con tus panas.': 'Burgers, BBC beer and live sports to share with your crew.',
    'Desliza pa’ conocernos': 'Scroll to get to know us', '¡Entra a nuestro parche!': 'Come join the crew!',
    'Ya hace parte de nuestra carta para que la disfrutes y te enchiles con tu parche.': 'Now on our menu, so you and your crew can enjoy it and feel the heat.',
    // Pola BBC
    'En draft': 'On draft', 'Alianza Burger Hill': 'Burger Hill partnership',
    'Pa’ que puedas brindar': 'So you can toast', 'con tu parche': 'with your crew',
    'Pola BBC fría y servida al momento pa’ acompañar tu burger y brindar con los panas.': 'Ice-cold BBC beer, poured fresh, to go with your burger and toast with your buddies.',
    'Salud ★ Gol ★ Parche ★ Salud ★ Gol ★ Parche ★': 'Cheers ★ Goal ★ Crew ★ Cheers ★ Goal ★ Crew ★',
    '¡Salud, parche!': 'Cheers, crew!', 'Jarra pa’l centro': 'A pitcher for the table', 'Brindis de gol': 'Goal toast',
    'En el grifo hoy': 'On tap today', '¡Goool!': 'Gooal!',
    // Deportes
    'Deportes en vivo': 'Live sports', 'pa’l parche': 'for the crew',
    'Nada mejor que Burger, pola y deportes con los amigos.': 'Nothing beats burgers, beer and sports with your friends.',
    '¡Arma combo y cae con tus panas!': 'Round up the squad and come on down!', 'Reserva tu mesa pa’l partido': 'Book your table for the game',
    'EN VIVO': 'LIVE', 'TU PARCHE': 'YOUR CREW',
    'Partido en vivo ★ Pola BBC fría ★ Burger Hill vs tu parche ★ Arma combo ★ Que ruede el balón ★': 'Live game ★ Ice-cold BBC beer ★ Burger Hill vs your crew ★ Round up the squad ★ Let the ball roll ★',
    // Burger nueva
    'Recién salida de la plancha': 'Fresh off the grill', '¡No olvides esta': 'Don’t miss this', 'nueva creación!': 'new creation!',
    'Smasheada con jalapeños y cebolla en julianas, bañada en salsa de tocineta ahumada. ¡Ñami ñami!': 'Smashed with jalapeños and julienned onions, drenched in smoky bacon sauce. Yum yum!',
    // Hijos
    'Plan en familia': 'Family plan', 'Entretenimiento pa’ tus hijos,': 'Fun for your kids,', 'pa’ que comas tranquilo': 'so you can eat in peace',
    'Mientras ellos se divierten, tú disfrutas la burger parchadito.': 'While they have fun, you kick back and enjoy your burger.',
    'Futbolín pa’ los cracks': 'Foosball for little champs', 'Máquina de peluches': 'Claw machine', 'Zona de dibujo': 'Drawing corner',
    'Menú infantil para ellos': 'A kids’ menu just for them', 'Menú infantil': 'Kids’ menu',
    'Combo de Campeones': 'Champions Combo', 'Hamburguesa de 90 g de queso y tocineta, papas y jugo Del Valle.': '90 g cheese and bacon burger, fries and Del Valle juice.',
    'Combo Súper Héroe': 'Super Hero Combo', 'Nuggets de pollo en panko, papas, miel de abejas y jugo Del Valle.': 'Panko chicken nuggets, fries, honey and Del Valle juice.',
    // Vino
    'chisme': 'gossip', 'Pa’l': 'Time to', 'Pa’ la tertulia': 'For a good chat', 'Vinito y Tinto de Verano': 'Wine & Tinto de Verano',
    'pa’ tirar chismecito': 'for some juicy gossip',
    'Definitivamente este es el maridaje perfecto pa’ desatrasarte con tus amigas.': 'The perfect pairing to catch up on everything with your girlfriends.',
    'Jarra de tinto de verano': 'Tinto de verano pitcher', 'Pa’ los chismes largos': 'For the long gossip sessions',
    'Copa de vino': 'Glass of wine', 'Pa’ calentar motores': 'To warm things up', 'Botella de vino tinto o blanco': 'Bottle of red or white wine',
    'Cuando la cosa ya se complicó': 'When the story gets complicated', 'Soda de vino': 'Wine spritzer', 'Pa’ refrescar la burger': 'To cool down with your burger',
    'Con harto hielo': 'With plenty of ice',
    // Música
    'Suena en Spotify': 'Playing on Spotify', 'La playlist de Burger Hill': 'The Burger Hill playlist', 'Música pa’ parchar': 'Music to hang out to',
    'La música que suena en el parche, pa’ que la pongas en tu casa, en el carro o mientras llegas por tu burger.': 'The music that plays at our spot, so you can play it at home, in the car or on your way to grab your burger.',
    // Burger Vibes
    'Creamos este festival hamburguesero para que una vez al año puedas parchártelo con tus amigos y familia.': 'We created this burger festival so that once a year you can enjoy it with your friends and family.',
    'Quiero ser patrocinador': 'I want to be a sponsor', 'Sigue a @burgervibes.mzl': 'Follow @burgervibes.mzl',
    // Reservas
    'Reserva tu mesa': 'Book your table', 'Guárdanos la mesa del parche': 'Save a table for the crew',
    'Elige sede, día, hora y cuántos son. Te enviamos la solicitud por WhatsApp y la sede te confirma.': 'Pick the location, day, time and how many of you. We send the request through WhatsApp and the location confirms it.',
    'Viernes y sábados no recibimos reservas.': 'No reservations on Fridays and Saturdays.', 'Esos días la mesa es por orden de llegada.': 'On those days it’s first come, first served.',
    'Tu reserva': 'Your booking', 'Elige una hora': 'Pick a time', '1 · Sede': '1 · Location', '2 · Día': '2 · Day', '3 · Hora': '3 · Time',
    'Ya no quedan horas hoy. Elige otro día.': 'No times left today. Pick another day.', '4 · Personas': '4 · People', 'Ocasión': 'Occasion',
    '(opcional)': '(optional)', '5 · ¿A nombre de quién?': '5 · Who’s the booking for?',
    'Más de 20 personas o evento privado:': 'More than 20 people or a private event?', 'cotízalo aquí': 'get a quote here',
    // Buzón
    'Buzón del parche': 'Crew feedback box', 'Esto lo hacemos pa’ seguir mejorando este parche de amigos': 'Help us keep making this the best spot for friends',
    'Cuéntanos cómo te fue. Toma menos de un minuto.': 'Tell us how it went. It takes less than a minute.',
    '¿En qué sede estuviste?': 'Which location did you visit?', '¿Cómo calificas tu visita?': 'How would you rate your visit?',
    'Toca las estrellas': 'Tap the stars', '¿Nos recomendarías con tus panas?': 'Would you recommend us to your buddies?',
    '0 · Nada probable': '0 · Not likely', '10 · Fijo que sí': '10 · For sure!', 'Cuéntanos más': 'Tell us more', 'Tu nombre': 'Your name',
    'Contacto': 'Contact', 'Califica para enviar': 'Rate us to send', 'Tu opinión le llega directo al parche de Burger Hill.': 'Your feedback goes straight to the Burger Hill crew.',
    '¡Gracias, pana!': 'Thanks, buddy!', 'Dejar otra opinión': 'Leave more feedback',
    'Tu opinión ya le llegó al parche de Burger Hill. La leemos toda y, si hace falta, te escribimos.': 'Your feedback reached the Burger Hill crew. We read every word and, if needed, we’ll reach out.',
    // Aliados y pie
    'Gracias, parceros': 'Thanks, partners', 'Nuestros amigos aliados': 'Our partner friends', '¡El parche de los amigos!': 'Where the crew hangs out!',
    'Cl. 63 #23c-68 · Terraza': 'Cl. 63 #23c-68 · Terrace',
    'Lun–jue 4:00–9:30 p. m. · Vie 4:00–10:30 p. m. · Sáb 12:00–10:30 p. m. · Dom 12:00–9:30 p. m.': 'Mon–Thu 4:00–9:30 p.m. · Fri 4:00–10:30 p.m. · Sat 12:00–10:30 p.m. · Sun 12:00–9:30 p.m.',
    'Lun–mar 4:00–9:30 p. m. · Mié–jue 12:00–9:30 p. m. · Vie–sáb 12:00–10:30 p. m. · Dom 12:00–9:30 p. m.': 'Mon–Tue 4:00–9:30 p.m. · Wed–Thu 12:00–9:30 p.m. · Fri–Sat 12:00–10:30 p.m. · Sun 12:00–9:30 p.m.',
    'Síguenos': 'Follow us',
    // Atributos (descripciones para lectores de pantalla, campos y fotos)
    'Burger Hill, inicio': 'Burger Hill, home', 'Principal': 'Main', 'Accesos rápidos': 'Quick links',
    'Smash burger de Burger Hill con cheddar fundido, tocineta y jalapeño': 'Burger Hill smash burger with melted cheddar, bacon and jalapeño',
    'Pola BBC sirviéndose de la jarra a los vasos': 'BBC beer being poured from the pitcher into glasses',
    'Así se vive el parche en Burger Hill': 'This is how the crew hangs out at Burger Hill',
    'Amigos brindando con pola BBC bajo el aviso de Burger Hill': 'Friends toasting with BBC beer under the Burger Hill sign',
    'Amigos riendo en la mesa con burgers y jarras de pola BBC': 'Friends laughing at the table with burgers and pitchers of BBC beer',
    'Parche brindando con pola BBC en una mesa de Burger Hill': 'A crew toasting with BBC beer at a Burger Hill table',
    'Neón de BBC con el logo de Burger Hill': 'BBC neon sign with the Burger Hill logo',
    'Parche de amigos celebrando un gol y brindando con pola en Burger Hill': 'Friends celebrating a goal and toasting with beer at Burger Hill',
    'Burger recién salida de la plancha': 'Burger fresh off the grill',
    'Smash burger con cheddar fundido, tocineta y humo saliendo': 'Smash burger with melted cheddar, bacon and rising smoke',
    'Papá e hija jugando futbolín en Burger Hill': 'Dad and daughter playing foosball at Burger Hill', 'Niña feliz jugando futbolín': 'Happy girl playing foosball',
    'Niña jugando en la máquina de peluches': 'Girl playing the claw machine', 'Niño dibujando en el tablero de Burger Hill': 'Boy drawing on the Burger Hill board',
    'Combo de Campeones: hamburguesa de queso y tocineta con papas y jugo': 'Champions Combo: cheese and bacon burger with fries and juice',
    'Nuggets de pollo en panko con papas': 'Panko chicken nuggets with fries', 'Copa de tinto de verano con hielo, bien fría': 'Ice-cold glass of tinto de verano',
    'Playlist BURGER HILL en Spotify': 'BURGER HILL playlist on Spotify',
    'Mascota de Burger Vibes: una burger con gorra, gafas y grabadora': 'Burger Vibes mascot: a burger with a cap, sunglasses and a boombox',
    'Asistente sonriendo con su burger en Burger Vibes': 'Guest smiling with a burger at Burger Vibes', 'Pareja comiendo burger y papas en el festival': 'Couple eating a burger and fries at the festival',
    'Pareja con gorras de Burger Vibes junto al mural Vibes': 'Couple in Burger Vibes caps by the Vibes mural', 'El festival de noche con banderines y luces': 'The festival at night with bunting and lights',
    'Niña en hombros frente a la tarima de Burger Vibes': 'Girl on shoulders in front of the Burger Vibes stage', 'Niños jugando futbolín en el festival': 'Kids playing foosball at the festival',
    'Una persona menos': 'One less person', 'Una persona más': 'One more person',
    'Califica tu visita a Burger Hill': 'Rate your visit to Burger Hill',
    '1 de 5 estrellas': '1 of 5 stars', '2 de 5 estrellas': '2 of 5 stars', '3 de 5 estrellas': '3 of 5 stars', '4 de 5 estrellas': '4 of 5 stars', '5 de 5 estrellas': '5 of 5 stars',
    'Lo que más te gustó y lo que podemos mejorar…': 'What you liked most and what we can improve…', '¿Cómo te llamas?': 'What’s your name?', 'Celular o correo': 'Phone or email',
    'Logos de nuestros aliados': 'Our partners’ logos', 'Ver en pantalla completa': 'View full screen', 'Pantalla completa': 'Full screen',
    'Burger Hill · El parche de los amigos': 'Burger Hill · Where the crew hangs out'
  };
  var ATRS = ['alt', 'aria-label', 'placeholder', 'title'];
  var orig = new WeakMap();   // nodo → texto original en español
  var origAtr = new WeakMap();
  var tituloEs = document.title;

  function cambiar(texto, en) {
    var limpio = texto.replace(/\s+/g, ' ').trim();
    if (!en || !EN[limpio]) return texto;
    var m = texto.match(/^(\s*)[\s\S]*?(\s*)$/);
    return m[1] + EN[limpio] + m[2];
  }
  function aplicar(lang) {
    var en = lang === 'en';
    window.BH_LANG = lang;
    document.documentElement.lang = lang;
    document.title = en ? (EN[tituloEs] || tituloEs) : tituloEs;
    var w = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, {
      acceptNode: function (n) { var p = n.parentNode && n.parentNode.nodeName; return p === 'SCRIPT' || p === 'STYLE' || n.parentNode.closest('[data-no-trad]') ? NodeFilter.FILTER_REJECT : NodeFilter.FILTER_ACCEPT; }
    });
    var n;
    while ((n = w.nextNode())) {
      if (!orig.has(n)) { if (!n.nodeValue.trim()) continue; orig.set(n, n.nodeValue); }
      var nuevo = cambiar(orig.get(n), en);
      if (n.nodeValue !== nuevo) n.nodeValue = nuevo;
    }
    document.querySelectorAll('[' + ATRS.join('],[') + ']').forEach(function (el) {
      if (el.closest('[data-no-trad]')) return;
      var o = origAtr.get(el);
      if (!o) { o = {}; ATRS.forEach(function (a) { if (el.hasAttribute(a)) o[a] = el.getAttribute(a); }); origAtr.set(el, o); }
      Object.keys(o).forEach(function (a) { el.setAttribute(a, cambiar(o[a], en)); });
    });
    var b = document.getElementById('btnIdioma');
    if (b) {
      b.textContent = en ? 'ES' : 'EN';
      b.setAttribute('aria-label', en ? 'Cambiar a español' : 'Switch to English');
      b.setAttribute('lang', en ? 'es' : 'en');
    }
    try { localStorage.setItem('bh-lang', lang); } catch (e) {}
    document.dispatchEvent(new CustomEvent('bhlang', { detail: lang }));
  }

  var pedido = (location.search.match(/[?&]lang=(en|es)\b/) || [])[1], guardado = null;
  try { guardado = localStorage.getItem('bh-lang'); } catch (e) {}
  var inicial = pedido || guardado || (/^en\b/i.test(navigator.language || '') ? 'en' : 'es');
  window.BH_LANG = inicial;
  window.bhIdioma = aplicar;
  if (inicial === 'en') aplicar('en');
  var b = document.getElementById('btnIdioma');
  if (b) {
    if (inicial !== 'en') { b.textContent = 'EN'; b.setAttribute('aria-label', 'Switch to English'); b.setAttribute('lang', 'en'); }
    b.addEventListener('click', function () { aplicar(window.BH_LANG === 'en' ? 'es' : 'en'); });
  }
})();
