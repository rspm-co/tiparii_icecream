(() => {
  const app = document.getElementById('booking-app');
  const config = window.tipariiBooking;
  let step = 1, csrf = '', busy = false, widgetId = null, verification = '';
  const data = { key: Array.from(crypto.getRandomValues(new Uint8Array(32)), x => x.toString(16).padStart(2, '0')).join('') };
  const escape = value => String(value ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' }[c]));
  const field = (name, label, type = 'text', extra = '') => `<label>${label}<input name="${name}" type="${type}" value="${escape(data[name])}" ${extra}></label>`;
  const translations = { 'Business Owner':'व्यावसायिक', 'Salaried Professional':'नोकरदार', 'Self Employed':'स्वयंरोजगार', 'Homemaker':'गृहिणी', 'Student':'विद्यार्थी', 'Other':'इतर', 'Pune & PCMC':'पुणे व पिंपरी-चिंचवड', 'Other than Pune & PCMC':'पुणे व पिंपरी-चिंचवड व्यतिरिक्त', 'Ready to Invest':'गुंतवणुकीसाठी तयार आहे', 'Arranging Funds':'निधीची व्यवस्था करत आहे', 'Just Exploring':'सध्या माहिती घेत आहे', 'Yes':'होय', 'No':'नाही', 'Within 30 Days':'३० दिवसांच्या आत', '1-3 Months':'१ ते ३ महिन्यांच्या आत', '3-6 Months':'३ ते ६ महिन्यांच्या आत', 'Not Decided':'अद्याप निश्चित नाही' };
  const select = (name, label, options) => `<label>${label}<select name="${name}" required><option value="">Select / निवडा</option>${options.map(value => `<option value="${escape(value)}" ${data[name] === value ? 'selected' : ''}>${escape(value)}${translations[value] ? ' / ' + escape(translations[value]) : ''}</option>`).join('')}</select></label>`;
  const office = 'Office No. 101 &amp; 102, Lake Breeze Society, Gujarwadi Phata, Katraj, Pune 411046';
  const clock = value => { const [hour, minute] = String(value).split(':').map(Number); return `${hour % 12 || 12}:${String(minute).padStart(2,'0')} ${hour >= 12 ? 'PM' : 'AM'}`; };
  const pages = {
    1: () => `<div class="welcome"><h2>Start Your Sweet Business Journey</h2><p>आपल्या गोड व्यावसायिक प्रवासाची सुरुवात करा!</p><p>Become a part of the Tiparii franchise family. Book your appointment with our franchise team.</p><div class="office-info"><strong>Monday to Saturday / सोमवार ते शनिवार</strong><br>Appointments: 12:00 PM–2:00 PM and 3:00 PM–5:00 PM<br>Lunch break: 2:00 PM–3:00 PM<br>One-hour sessions · 10 seats per slot · 1–3 seats per booking</div><div class="office-info"><strong>Visit our office</strong><br>${office}<br><strong>Office hours:</strong> Monday–Saturday, 10:00 AM–7:00 PM</div></div>`,
    2: () => '<h2>Personal Information<br>वैयक्तिक माहिती</h2>' + field('name','Full Name / संपूर्ण नाव *','text','required minlength="2" maxlength="120"') + field('phone','WhatsApp Number / व्हॉट्सॲप क्रमांक * (+91)','tel','required pattern="[6-9][0-9]{9}" maxlength="10"') + field('email','Email Address / ई-मेल आयडी (optional)','email','maxlength="190"') + field('city','Current City / सध्याचे शहर *','text','required minlength="2" maxlength="120"') + select('occupation','Current Occupation / सध्याचा व्यवसाय *',['Business Owner','Salaried Professional','Self Employed','Homemaker','Student','Other']),
    3: () => '<h2>Franchise Information<br>फ्रँचायझी संबंधित माहिती</h2>' + select('region','Preferred Region / पसंतीचा विभाग *',['Pune & PCMC','Other than Pune & PCMC']) + field('location','Preferred Franchise Location / फ्रँचायझीसाठी पसंतीचे ठिकाण *','text','required minlength="2" maxlength="180"') + select('readiness','Investment Readiness / गुंतवणुकीची तयारी *',['Ready to Invest','Arranging Funds','Just Exploring']) + select('experience','Business Experience / व्यवसायाचा पूर्वानुभव *',['Yes','No']) + select('timeline','Expected Starting Timeline / अपेक्षित कालावधी *',['Within 30 Days','1-3 Months','3-6 Months','Not Decided']),
    4: () => '<h2>Choose your meeting.</h2>' + field('date','Appointment date','date','required') + '<fieldset class="slot-field"><legend>Choose a time</legend><div class="slot-cards" id="slotCards"><p>Choose a date to see available times.</p></div></fieldset>' + select('seats','Number of seats',['1','2','3']) + field('message','Additional queries (optional)','text','maxlength="1000"'),
    5: () => `<h2>Review Your Appointment<br>आपल्या माहितीची पडताळणी करा</h2><div class="summary"><strong>${escape(data.name)}</strong> · +91 ${escape(data.phone)}<br>${data.email ? `${escape(data.email)}<br>` : ''}${escape(data.city)} · ${escape(data.occupation)}<br><strong>Region:</strong> ${escape(data.region)}<br><strong>Location:</strong> ${escape(data.location)}<br><strong>Investment readiness:</strong> ${escape(data.readiness)}<br><strong>Business experience:</strong> ${escape(data.experience)}<br><strong>Start timeline:</strong> ${escape(data.timeline)}<br>${data.message ? `<strong>Queries:</strong> ${escape(data.message)}<br>` : ''}<strong>Meeting:</strong> ${escape(data.date)} · ${escape(clock(data.time))}–${escape(clock(data.end))}<br><strong>Seats:</strong> ${escape(data.seats)}<br>${office}</div><label><input type="checkbox" name="consent" required> I agree to receive appointment confirmations and reminders via WhatsApp. / भेटीची पुष्टी व स्मरणपत्रे व्हॉट्सॲपद्वारे प्राप्त करण्यास मी संमती देत आहे.</label><p><a href="https://tiparii.com/privacy-policy.html" target="_blank" rel="noopener">Privacy Policy</a> · <a href="https://tiparii.com/terms.html" target="_blank" rel="noopener">Terms</a></p>${config.local ? '' : '<div id="turnstile"></div><label class="honeypot" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>'}`,
    6: () => `<h2>Appointment Confirmed!<br>आपली भेट निश्चित झाली आहे!</h2><p>Thank you, ${escape(data.name)}. Your ${config.local ? 'local test ' : ''}appointment has been saved.</p><div class="summary"><strong>Booking ID / बुकिंग क्रमांक:</strong> ${escape(data.reference)}<br>${escape(data.date)} · ${escape(clock(data.time))}–${escape(clock(data.end))}<br><strong>Seats:</strong> ${escape(data.seats)}<br>${office}</div><p><a href="https://www.google.com/maps/search/?api=1&query=Lake+Breeze+Society+Gujarwadi+Phata+Katraj+Pune+411046" target="_blank" rel="noopener">Get Directions / पत्ता पहा ↗</a></p><p><a href="https://tiparii.com/">Visit Website / वेबसाईटला भेट द्या ↗</a></p>`
  };
  async function loadSlots(date, node) {
    node.innerHTML = '<p>Loading available times…</p>';
    try {
      const response = await fetch(config.endpoint + '?date=' + encodeURIComponent(date));
      const result = await response.json(); if (!response.ok) throw Error(result.error);
      node.innerHTML = result.slots.map(slot => `<label class="slot-card ${!slot.available ? 'is-unavailable' : ''}"><input type="radio" name="time" value="${escape(slot.time)}" data-end="${escape(slot.end)}" data-remaining="${Number(slot.remaining)}" required ${!slot.available ? 'disabled' : ''} ${data.time === slot.time && slot.available ? 'checked' : ''}><span><strong>${escape(clock(slot.time))}–${escape(clock(slot.end))}</strong><small>${slot.available ? `${Number(slot.remaining)} of 10 seats available` : 'Fully booked'}</small></span></label>`).join('');
      node.querySelectorAll('input').forEach(input => input.addEventListener('change', () => { data.end = input.dataset.end; }));
    } catch (error) { node.innerHTML = '<p class="error">' + escape(error.message) + '</p>'; }
  }
  function render() {
    if (widgetId !== null && window.turnstile) window.turnstile.remove(widgetId);
    widgetId = null; verification = '';
    document.getElementById('booking-progress').value = step;
    document.getElementById('step-counter').textContent = `Step ${step} of 6`;
    app.innerHTML = `<form class="booking-form"><p class="eyebrow">STEP ${step} OF 6${config.local ? ' · LOCAL TEST' : ''}</p>${pages[step]()}<p class="error" role="alert"></p>${step < 6 ? `<button type="submit" ${step === 5 && !config.local ? 'disabled' : ''}>${step === 1 ? 'Start booking' : step === 5 ? 'Confirm appointment' : 'Continue'} →</button>${step > 1 ? '<button type="button" class="secondary">Back</button>' : ''}` : ''}</form>`;
    const form = app.querySelector('form');
    if (step === 4) {
      const date = form.elements.date, now = new Date();
      const localDate = d => `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
      date.min = localDate(new Date(now.getFullYear(), now.getMonth(), now.getDate()+1));
      date.max = localDate(new Date(now.getFullYear(), now.getMonth(), now.getDate()+15));
      date.addEventListener('change', () => { data.time = ''; data.end = ''; loadSlots(date.value, document.getElementById('slotCards')); });
      if (date.value) loadSlots(date.value, document.getElementById('slotCards'));
    }
    if (step === 5 && !config.local) {
      if (!window.turnstile) form.querySelector('.error').textContent = 'Security verification could not load. Please refresh and try again.';
      else widgetId = window.turnstile.render('#turnstile', { sitekey: config.siteKey, action: config.action, callback: token => { verification = token; form.querySelector('[type=submit]').disabled = false; }, 'expired-callback': () => { verification = ''; form.querySelector('[type=submit]').disabled = true; }, 'error-callback': () => { verification = ''; form.querySelector('[type=submit]').disabled = true; form.querySelector('.error').textContent = 'Security verification failed. Please try again.'; } });
    }
    form.querySelector('.secondary')?.addEventListener('click', () => { step--; render(); });
    form.addEventListener('submit', async event => {
      event.preventDefault(); if (busy || !form.reportValidity()) return;
      if (step === 4) {
        const selected = form.querySelector('input[name="time"]:checked');
        if (!selected) { form.querySelector('.error').textContent = 'Please choose a time slot.'; return; }
        if (Number(form.elements.seats.value) > Number(selected.dataset.remaining)) { form.querySelector('.error').textContent = 'Not enough seats remain in this slot.'; return; }
        data.end = selected.dataset.end;
      }
      new FormData(form).forEach((value, key) => { data[key] = value; });
      if (step !== 5) { step++; render(); return; }
      if (!config.local && !verification) return;
      busy = true; form.querySelector('[type=submit]').disabled = true;
      try {
        const response = await fetch(config.endpoint, { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({ ...data, csrf, consent:true, turnstileToken:verification }) });
        const result = await response.json(); if (!response.ok) throw Error(result.error);
        data.reference = result.reference; step = 6; render();
      } catch (error) {
        form.querySelector('.error').textContent = error.message || 'Unable to book. Please try again.';
        if (!config.local && widgetId !== null && window.turnstile) { verification = ''; window.turnstile.reset(widgetId); }
        else form.querySelector('[type=submit]').disabled = false;
      } finally { busy = false; }
    });
  }
  fetch(config.endpoint).then(response => { if (!response.ok) throw Error(); return response.json(); }).then(result => { csrf = result.csrf; render(); }).catch(() => { app.textContent = 'The booking service is temporarily unavailable. Please try again later.'; });
})();
