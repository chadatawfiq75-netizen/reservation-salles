const form = document.getElementById('resForm');
if (form) {
  const box = document.getElementById('availability');
  const timeline = document.getElementById('timeline');
  const toMin = t => { const [h, m] = t.split(':'); return Number(h) * 60 + Number(m); };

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

  const drawTimeline = async () => {
    if (!timeline) return;
    const d = form.date.value;
    if (!d) { timeline.innerHTML = '<p>Choisissez une date pour voir les créneaux.</p>'; return; }
    try {
      const res = await fetch(`room_slots.php?room_id=${form.room_id.value}&date=${d}`);
      const data = await res.json();
      let html = '<div style="display:grid;grid-template-columns:repeat(6,1fr);gap:4px">';
      for (let h = 8; h < 20; h++) {
        let cls = 'free';
        for (const slot of data.slots) {
          if (toMin(slot.start) < (h + 1) * 60 && toMin(slot.end) > h * 60) cls = slot.type;
        }
        html += `<div class="${cls}" style="padding:10px 0;text-align:center;border-radius:6px;font-size:.85rem">${String(h).padStart(2, '0')}h</div>`;
      }
      html += '</div>';
      if (data.slots.length) {
        html += '<p><strong>Créneaux déjà pris :</strong> ' +
          data.slots.map(s => `${s.start}–${s.end}${s.type === 'maint' ? ' (maintenance)' : ''}`).join(', ') + '</p>';
      } else {
        html += '<p>Aucune réservation ce jour-là.</p>';
      }
      timeline.innerHTML = html;
    } catch (err) { timeline.innerHTML = ''; }
  };

  form.date.addEventListener('change', () => { drawTimeline(); check(); });
  form.start.addEventListener('change', check);
  form.end.addEventListener('change', check);
  drawTimeline();
}