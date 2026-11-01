// Vérification de disponibilité en temps réel (AJAX) sur la page de réservation
const form = document.getElementById('resForm');
if (form) {
  const box = document.getElementById('availability');
  const check = async () => {
    const d = form.date.value, s = form.start.value, e = form.end.value;
    if (!d || !s || !e) return;
    const url = `check_availability.php?room_id=${form.room_id.value}&date=${d}&start=${s}&end=${e}`;
    try {
      const res = await fetch(url);
      const data = await res.json();
      box.textContent = data.message;
      box.className = data.available ? 'ok' : 'ko';
    } catch (err) { box.textContent = ''; }
  };
  ['date', 'start', 'end'].forEach(n => form[n].addEventListener('change', check));
}
