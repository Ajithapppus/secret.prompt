/* SECRET.AI - static (no PHP) admin: login panel + project editor.
   Data is saved in this browser's localStorage. */
(function () {
    'use strict';
    var USER = 'ajith';
    var PASS_HASH = '9fdb1cece372a65eb0bc7e7c222cb273c274445c2b48a4138b3c3ce6d0a7f4fb';
    var SALT = 'secret.ai/';
    var KEY = 'secretai_projects_v1';   // legacy localStorage key (migrated)
    var DB = 'secretai', STORE = 'kv', REC = 'projects';
    var AUTH = 'secretai_admin_auth';

    /* ---------- SHA-256 (pure JS, works on file://) ---------- */
    function sha256(msg) {
        var K = [0x428a2f98,0x71374491,0xb5c0fbcf,0xe9b5dba5,0x3956c25b,0x59f111f1,0x923f82a4,0xab1c5ed5,0xd807aa98,0x12835b01,0x243185be,0x550c7dc3,0x72be5d74,0x80deb1fe,0x9bdc06a7,0xc19bf174,0xe49b69c1,0xefbe4786,0x0fc19dc6,0x240ca1cc,0x2de92c6f,0x4a7484aa,0x5cb0a9dc,0x76f988da,0x983e5152,0xa831c66d,0xb00327c8,0xbf597fc7,0xc6e00bf3,0xd5a79147,0x06ca6351,0x14292967,0x27b70a85,0x2e1b2138,0x4d2c6dfc,0x53380d13,0x650a7354,0x766a0abb,0x81c2c92e,0x92722c85,0xa2bfe8a1,0xa81a664b,0xc24b8b70,0xc76c51a3,0xd192e819,0xd6990624,0xf40e3585,0x106aa070,0x19a4c116,0x1e376c08,0x2748774c,0x34b0bcb5,0x391c0cb3,0x4ed8aa4a,0x5b9cca4f,0x682e6ff3,0x748f82ee,0x78a5636f,0x84c87814,0x8cc70208,0x90befffa,0xa4506ceb,0xbef9a3f7,0xc67178f2];
        var h = [0x6a09e667,0xbb67ae85,0x3c6ef372,0xa54ff53a,0x510e527f,0x9b05688c,0x1f83d9ab,0x5be0cd19];
        var b = unescape(encodeURIComponent(msg)), l = b.length, i, j;
        var w = [];
        for (i = 0; i < l; i++) w[i >> 2] |= b.charCodeAt(i) << (24 - (i % 4) * 8);
        w[l >> 2] |= 0x80 << (24 - (l % 4) * 8);
        var n = (((l + 8) >> 6) + 1) * 16;
        for (i = 0; i < n; i++) if (w[i] === undefined) w[i] = 0;
        w[n - 1] = l * 8;
        function rr(x, c) { return (x >>> c) | (x << (32 - c)); }
        for (i = 0; i < n; i += 16) {
            var x = w.slice(i, i + 16), a = h.slice();
            for (j = 16; j < 64; j++) {
                var s0 = rr(x[j-15],7) ^ rr(x[j-15],18) ^ (x[j-15] >>> 3);
                var s1 = rr(x[j-2],17) ^ rr(x[j-2],19) ^ (x[j-2] >>> 10);
                x[j] = (x[j-16] + s0 + x[j-7] + s1) | 0;
            }
            for (j = 0; j < 64; j++) {
                var t1 = (a[7] + (rr(a[4],6) ^ rr(a[4],11) ^ rr(a[4],25)) + ((a[4] & a[5]) ^ (~a[4] & a[6])) + K[j] + x[j]) | 0;
                var t2 = ((rr(a[0],2) ^ rr(a[0],13) ^ rr(a[0],22)) + ((a[0] & a[1]) ^ (a[0] & a[2]) ^ (a[1] & a[2]))) | 0;
                a = [(t1 + t2) | 0, a[0], a[1], a[2], (a[3] + t1) | 0, a[4], a[5], a[6]];
            }
            for (j = 0; j < 8; j++) h[j] = (h[j] + a[j]) | 0;
        }
        return h.map(function (v) { return ('00000000' + (v >>> 0).toString(16)).slice(-8); }).join('');
    }

    /* ---------- project storage ---------- */
    var defaults = JSON.parse(JSON.stringify(window.SECRET_AI_PROJECTS || []));
    // Original images are stored as short references so only uploads use browser storage.
    function pack(list) {
        return list.map(function (p) {
            var q = Object.assign({}, p);
            ['before_image_url', 'after_image_url'].forEach(function (k) {
                for (var i = 0; i < defaults.length; i++) {
                    if (defaults[i].before_image_url === q[k]) { q[k] = '@def:' + i + ':before'; break; }
                    if (defaults[i].after_image_url === q[k]) { q[k] = '@def:' + i + ':after'; break; }
                }
            });
            return q;
        });
    }
    function unpack(list) {
        return list.map(function (p) {
            ['before_image_url', 'after_image_url'].forEach(function (k) {
                var m = /^@def:(\d+):(before|after)$/.exec(p[k] || '');
                if (m && defaults[+m[1]]) p[k] = defaults[+m[1]][m[2] + '_image_url'];
            });
            return p;
        });
    }
    function idb() {
        return new Promise(function (res, rej) {
            var r = indexedDB.open(DB, 1);
            r.onupgradeneeded = function () { r.result.createObjectStore(STORE); };
            r.onsuccess = function () { res(r.result); };
            r.onerror = function () { rej(r.error); };
        });
    }
    function idbDo(mode, fn) {
        return idb().then(function (db) {
            return new Promise(function (res, rej) {
                var tx = db.transaction(STORE, mode), req = fn(tx.objectStore(STORE));
                tx.oncomplete = function () { res(req && req.result); };
                tx.onerror = tx.onabort = function () { rej(tx.error); };
            });
        });
    }
    function load() {
        return idbDo('readonly', function (st) { return st.get(REC); }).then(function (a) {
            if (Array.isArray(a)) return unpack(a);
            try { // one-time migration from the older localStorage version
                var old = localStorage.getItem(KEY);
                if (old) { var o = JSON.parse(old); if (Array.isArray(o)) return unpack(o); }
            } catch (e) {}
            return null;
        }).catch(function () { return null; });
    }
    function renumber(list) {
        list.forEach(function (p, i) { p.id = i + 1; p.display_number = i + 1; p.display_label = (i + 1 < 10 ? '0' : '') + (i + 1); });
        return list;
    }
    function save(list) {
        renumber(list);
        var data = pack(list);
        return idbDo('readwrite', function (st) { return st.put(data, REC); })
            .then(function () { try { localStorage.removeItem(KEY); } catch (e) {} return true; })
            .catch(function () { alert('Could not save to browser storage. It may be disabled (private window) or full.'); return false; });
    }
    function clearSaved() { return idbDo('readwrite', function (st) { return st.delete(REC); }).catch(function () {}); }
    function loadScripts() {
        ['assets/js/showcase.js', 'assets/js/chatbot.js'].reduce(function (chain, src) {
            return chain.then(function () {
                return new Promise(function (res) {
                    var s = document.createElement('script');
                    var inline = document.querySelector('script[type="text/plain"][data-sa-src="' + src + '"]');
                    if (inline) { s.text = inline.textContent; document.body.appendChild(s); res(); }
                    else { s.src = src; s.onload = s.onerror = res; document.body.appendChild(s); }
                });
            });
        }, Promise.resolve());
    }

    function start(saved) {
    if (saved) window.SECRET_AI_PROJECTS = renumber(saved);

    /* ---------- helpers ---------- */
    function $(id) { return document.getElementById(id); }
    function el(tag, attrs, kids) {
        var n = document.createElement(tag);
        Object.keys(attrs || {}).forEach(function (k) {
            if (k === 'text') n.textContent = attrs[k]; else if (k === 'class') n.className = attrs[k];
            else if (k.indexOf('on') === 0) n.addEventListener(k.slice(2), attrs[k]); else n.setAttribute(k, attrs[k]);
        });
        (kids || []).forEach(function (c) { if (c) n.appendChild(c); });
        return n;
    }
    function resize(file) {
        return new Promise(function (res, rej) {
            var r = new FileReader();
            r.onerror = rej;
            r.onload = function () {
                var img = new Image();
                img.onerror = rej;
                img.onload = function () {
                    var m = 2400, s = Math.min(1, m / Math.max(img.width, img.height));
                    var c = document.createElement('canvas');
                    c.width = Math.round(img.width * s); c.height = Math.round(img.height * s);
                    c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
                    res(c.toDataURL('image/jpeg', 0.9));
                };
                img.src = r.result;
            };
            r.readAsDataURL(file);
        });
    }

    /* ---------- rebuild public markup from saved projects ---------- */
    function rebuildPublic(list) {
        var pills = $('numberNavList'), thumbs = $('thumbnailsStrip');
        if (!list.length || !pills || !thumbs) return;
        pills.textContent = ''; thumbs.textContent = '';
        list.forEach(function (p, i) {
            if (i) pills.appendChild(el('span', { class: 'number-sep', 'aria-hidden': 'true', text: '|' }));
            pills.appendChild(el('button', { type: 'button', role: 'tab', class: 'number-pill' + (i ? '' : ' active'), 'data-index': String(i), 'aria-selected': i ? 'false' : 'true', 'aria-label': 'Show Project ' + p.display_label + ': ' + p.project_name, text: p.display_label }));
            thumbs.appendChild(el('button', { type: 'button', class: 'thumb-card' + (i ? '' : ' active'), 'data-index': String(i), 'aria-label': 'Open Project ' + p.display_label + ' - ' + p.project_name }, [
                el('div', { class: 'thumb-img-wrap' }, [
                    el('img', { src: p.after_image_url, alt: p.project_name, loading: 'lazy' }),
                    el('span', { class: 'thumb-num', text: p.display_label })
                ]),
                el('span', { class: 'thumb-title', text: p.project_name })
            ]));
        });
        var f = list[0];
        function setText(id, v) { var n = $(id); if (n) n.textContent = v; }
        setText('activeProjectNumber', f.display_label);
        setText('activeProjectTitle', f.project_name);
        setText('activeProjectPrompt', f.ai_prompt);
        setText('promptProjectName', 'Project ' + f.display_label + ' - ' + f.project_name);
        var d = $('activeProjectDescription');
        if (d) { d.textContent = f.description || ''; d.classList.toggle('is-hidden', !f.description); }
        if ($('afterImage')) $('afterImage').src = f.after_image_url;
        if ($('beforeImage')) $('beforeImage').src = f.before_image_url;
    }
    if (saved) rebuildPublic(window.SECRET_AI_PROJECTS);

    /* ---------- login modal ---------- */
    var modal = $('adminLoginModal');
    if (!modal) { loadScripts(); return; }
    var form = $('adminLoginForm'), userEl = $('adminUser'), passEl = $('adminPass'), errEl = $('adminLoginError');
    function showErr(m) { errEl.textContent = m; errEl.hidden = !m; }
    function openLogin() {
        if (sessionStorage.getItem(AUTH) === '1') { openPanel(); return; }
        showErr(''); modal.hidden = false; document.body.classList.add('admin-modal-open');
        setTimeout(function () { userEl.focus(); }, 30);
    }
    function closeLogin() { modal.hidden = true; document.body.classList.remove('admin-modal-open'); passEl.value = ''; }
    document.addEventListener('click', function (e) {
        var t = e.target.closest ? e.target.closest('#adminLoginBtn, .js-admin-open, .footer-admin-link') : null;
        if (t) { e.preventDefault(); var nav = $('mainNav'); if (nav) nav.classList.remove('open'); openLogin(); }
    });
    $('adminLoginClose').addEventListener('click', closeLogin);
    modal.addEventListener('mousedown', function (e) { if (e.target === modal) closeLogin(); });
    $('adminPwToggle').addEventListener('click', function () {
        var s = passEl.type === 'password'; passEl.type = s ? 'text' : 'password'; this.textContent = s ? 'Hide' : 'Show';
    });
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (userEl.value.trim().toLowerCase() === USER && sha256(SALT + passEl.value) === PASS_HASH) {
            sessionStorage.setItem(AUTH, '1'); closeLogin(); openPanel();
        } else { showErr('Invalid username or password.'); }
    });

    /* ---------- admin panel ---------- */
    var panel = null;
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { if (!modal.hidden) closeLogin(); else if (panel) closePanel(); }
    });
    function closePanel() { if (panel) { panel.remove(); panel = null; document.body.classList.remove('admin-modal-open'); } }
    function current() { return JSON.parse(JSON.stringify(window.SECRET_AI_PROJECTS || [])); }

    function openPanel() {
        closePanel();
        document.body.classList.add('admin-modal-open');
        panel = el('div', { class: 'sa-panel', role: 'dialog', 'aria-modal': 'true' });
        document.body.appendChild(panel);
        renderList();
    }

    function head(title) {
        return el('div', { class: 'sa-head' }, [
            el('h2', { text: title }),
            el('div', { class: 'sa-head-actions' }, [
                el('button', { class: 'btn btn-outline btn-sm', text: 'Log out', onclick: function () { sessionStorage.removeItem(AUTH); closePanel(); } }),
                el('button', { class: 'btn btn-gold btn-sm', text: 'Close', onclick: function () { closePanel(); location.reload(); } })
            ])
        ]);
    }

    function renderList() {
        var list = current();
        panel.textContent = '';
        var wrap = el('div', { class: 'sa-wrap' });
        wrap.appendChild(head('Admin Panel'));
        wrap.appendChild(el('p', { class: 'sa-note', text: 'Edit images and prompts. Changes are saved in this browser and appear on the site after you press Close.' }));
        wrap.appendChild(el('div', { class: 'sa-toolbar' }, [
            el('button', { class: 'btn btn-gold btn-sm', text: '+ Add project', onclick: function () { renderForm(null); } }),
            el('button', { class: 'btn btn-outline btn-sm', text: 'Export backup', onclick: exportJson }),
            el('button', { class: 'btn btn-outline btn-sm', text: 'Reset to original', onclick: function () {
                if (confirm('Discard all edits and restore the original projects?')) { clearSaved().then(function () { window.SECRET_AI_PROJECTS = JSON.parse(JSON.stringify(defaults)); renderList(); }); }
            } })
        ]));
        list.forEach(function (p, i) {
            var row = el('div', { class: 'sa-row' }, [
                el('div', { class: 'sa-thumbs' }, [
                    el('img', { src: p.before_image_url, alt: 'Before' }),
                    el('img', { src: p.after_image_url, alt: 'After' })
                ]),
                el('div', { class: 'sa-info' }, [
                    el('strong', { text: p.display_label + ' — ' + p.project_name }),
                    el('p', { text: (p.ai_prompt || '').slice(0, 130) + ((p.ai_prompt || '').length > 130 ? '...' : '') })
                ]),
                el('div', { class: 'sa-actions' }, [
                    el('button', { class: 'btn btn-outline btn-sm', text: '↑', title: 'Move up', onclick: function () { move(i, -1); } }),
                    el('button', { class: 'btn btn-outline btn-sm', text: '↓', title: 'Move down', onclick: function () { move(i, 1); } }),
                    el('button', { class: 'btn btn-gold btn-sm', text: 'Edit', onclick: function () { renderForm(i); } }),
                    el('button', { class: 'btn btn-outline btn-sm sa-del', text: 'Delete', onclick: function () {
                        if (confirm('Delete "' + p.project_name + '"?')) { var l = current(); l.splice(i, 1); save(l).then(function (ok) { if (ok) { window.SECRET_AI_PROJECTS = l; renderList(); } }); }
                    } })
                ])
            ]);
            wrap.appendChild(row);
        });
        if (!list.length) wrap.appendChild(el('p', { class: 'sa-note', text: 'No projects yet. Click "Add project".' }));
        panel.appendChild(wrap);
    }

    function move(i, d) {
        var l = current(), j = i + d;
        if (j < 0 || j >= l.length) return;
        var t = l[i]; l[i] = l[j]; l[j] = t;
        save(l).then(function (ok) { if (ok) { window.SECRET_AI_PROJECTS = l; renderList(); } });
    }

    function exportJson() {
        var blob = new Blob([JSON.stringify(current(), null, 2)], { type: 'application/json' });
        var a = el('a', { href: URL.createObjectURL(blob), download: 'secretai-projects-backup.json' });
        document.body.appendChild(a); a.click(); a.remove();
    }

    function renderForm(idx) {
        var l = current(), isNew = idx === null;
        var p = isNew ? { project_name: '', ai_prompt: '', description: '', before_image_url: '', after_image_url: '' } : l[idx];
        var imgs = { before: p.before_image_url, after: p.after_image_url };
        panel.textContent = '';
        var wrap = el('div', { class: 'sa-wrap' });
        wrap.appendChild(head(isNew ? 'Add Project' : 'Edit Project'));

        var name = el('input', { type: 'text', maxlength: '200', value: p.project_name });
        var prompt = el('textarea', { rows: '6' }); prompt.value = p.ai_prompt;
        var desc = el('textarea', { rows: '2' }); desc.value = p.description || '';
        var msg = el('p', { class: 'admin-modal-error', hidden: '' });

        function picker(key, label) {
            var prev = el('img', { class: 'sa-prev', alt: label + ' preview' });
            if (imgs[key]) prev.src = imgs[key];
            var inp = el('input', { type: 'file', accept: 'image/jpeg,image/png,image/webp' });
            inp.addEventListener('change', function () {
                if (!inp.files[0]) return;
                resize(inp.files[0]).then(function (d) { imgs[key] = d; prev.src = d; }).catch(function () { alert('Could not read that image.'); });
            });
            return el('div', { class: 'sa-pick' }, [el('label', { text: label + ' image' }), prev, inp]);
        }

        wrap.appendChild(el('div', { class: 'sa-form' }, [
            el('label', { text: 'Project name *' }), name,
            el('div', { class: 'sa-picks' }, [picker('before', 'Before'), picker('after', 'After')]),
            el('label', { text: 'AI prompt *' }), prompt,
            el('label', { text: 'Description (optional)' }), desc,
            msg,
            el('div', { class: 'sa-toolbar' }, [
                el('button', { class: 'btn btn-gold', text: 'Save', onclick: function () {
                    if (!name.value.trim() || !prompt.value.trim() || !imgs.before || !imgs.after) {
                        msg.textContent = 'Name, prompt, and both images are required.'; msg.hidden = false; return;
                    }
                    var rec = { project_name: name.value.trim(), ai_prompt: prompt.value.trim(), description: desc.value.trim(), before_image_url: imgs.before, after_image_url: imgs.after };
                    if (isNew) l.push(rec); else l[idx] = Object.assign({}, l[idx], rec);
                    save(l).then(function (ok) { if (ok) { window.SECRET_AI_PROJECTS = l; renderList(); } });
                } }),
                el('button', { class: 'btn btn-outline', text: 'Cancel', onclick: renderList })
            ])
        ]));
        panel.appendChild(wrap);
    }
    loadScripts();
    } // start

    load().then(start);
})();
