/* ============================================================================
   SECRET.AI — Interactive Black & Gold WhatsApp Chatbot Widget
   ============================================================================ */

(function () {
    'use strict';

    const cfg = window.SECRET_AI_CHATBOT_CONFIG || {};
    const siteName = cfg.siteName || 'SECRET.AI';
    const logoUrl = cfg.logoUrl || 'assets/images/secret-ai-logo.png';
    const waDigits = String(cfg.whatsappNumber || '917736707073').replace(/\D+/g, '');
    const email = cfg.email || 'ajithappus207@gmail.com';
    const phone = cfg.phone || '+91 77367 07073';
    const instagramUrl = cfg.instagramUrl || 'https://www.instagram.com/secret_tech.ai?fqnt=MW93MXI0MXRmenVtOA==';
    const defaultMsg = cfg.defaultMessage || 'Hello SECRET.AI, I would like to inquire about an AI image transformation.';

    if (!waDigits) return;

    function waLink(message) {
        const text = (message || defaultMsg).trim();
        return 'https://wa.me/' + waDigits + (text ? '?text=' + encodeURIComponent(text) : '');
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function formatTime() {
        try {
            return new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        } catch (_) {
            return 'Now';
        }
    }

    // Hide original plain anchor button if present so chatbot launcher replaces it cleanly
    const existingFloat = document.querySelector('.floating-whatsapp');
    if (existingFloat) {
        existingFloat.style.display = 'none';
    }

    // Build widget DOM
    const root = document.createElement('div');
    root.className = 'sai-chat-root';
    root.innerHTML =
        '<div class="sai-chat-window" id="saiChatWindow" role="dialog" aria-modal="false" aria-label="' + escapeHtml(siteName) + ' WhatsApp Assistant" hidden>' +
            '<div class="sai-chat-header">' +
                '<div class="sai-chat-avatar-wrap">' +
                    '<img src="' + escapeHtml(logoUrl) + '" alt="' + escapeHtml(siteName) + '" class="sai-chat-avatar">' +
                    '<span class="sai-online-dot" aria-hidden="true"></span>' +
                '</div>' +
                '<div class="sai-chat-header-info">' +
                    '<strong>' + escapeHtml(siteName) + ' Assistant</strong>' +
                    '<span>Online &bull; WhatsApp Support</span>' +
                '</div>' +
                '<button type="button" class="sai-chat-close" id="saiChatClose" aria-label="Close chat">&times;</button>' +
            '</div>' +
            '<div class="sai-chat-body" id="saiChatBody" aria-live="polite"></div>' +
            '<div class="sai-chat-quick" id="saiChatQuick">' +
                '<button type="button" class="sai-chip" data-query="how many images">How Many Images?</button>' +
                '<button type="button" class="sai-chip" data-query="transformations">View Transformations</button>' +
                '<button type="button" class="sai-chip" data-query="prompts">How to Copy Prompts</button>' +
                '<button type="button" class="sai-chip" data-query="pricing">Custom AI Edit</button>' +
                '<button type="button" class="sai-chip" data-query="contact">Contact &amp; Instagram</button>' +
            '</div>' +
            '<form class="sai-chat-form" id="saiChatForm" autocomplete="off">' +
                '<input type="text" id="saiChatInput" placeholder="Ask anything or write a WhatsApp message..." maxlength="500" aria-label="Type your message">' +
                '<button type="submit" class="sai-chat-send" aria-label="Send message">' +
                    '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>' +
                '</button>' +
            '</form>' +
        '</div>' +
        '<button type="button" class="sai-chat-launcher" id="saiChatLauncher" aria-label="Open WhatsApp Chatbot" aria-expanded="false" aria-controls="saiChatWindow">' +
            '<svg class="sai-icon-open" width="28" height="28" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">' +
                '<path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.5 0 .16 5.34.16 11.9c0 2.1.55 4.15 1.59 5.95L0 24l6.31-1.65a11.9 11.9 0 0 0 5.75 1.47h.01c6.55 0 11.89-5.34 11.89-11.9 0-3.18-1.24-6.17-3.44-8.44zM12.07 21.8h-.01a9.88 9.88 0 0 1-5.04-1.38l-.36-.21-3.75.98 1-3.65-.24-.37a9.87 9.87 0 0 1-1.51-5.27c0-5.45 4.44-9.89 9.9-9.89 2.64 0 5.13 1.03 7 2.9a9.83 9.83 0 0 1 2.9 7c0 5.45-4.44 9.89-9.89 9.89zm5.42-7.41c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.16-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.21-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.08-.8.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.22 3.08.15.2 2.1 3.21 5.08 4.5.71.31 1.26.49 1.69.63.71.22 1.36.19 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35z"/>' +
            '</svg>' +
            '<svg class="sai-icon-close" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
                '<line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line>' +
            '</svg>' +
            '<span class="sai-unread-badge" id="saiUnreadBadge">1</span>' +
            '<span class="wa-pulse" aria-hidden="true"></span>' +
        '</button>';

    document.body.appendChild(root);

    const win = document.getElementById('saiChatWindow');
    const launcher = document.getElementById('saiChatLauncher');
    const closeBtn = document.getElementById('saiChatClose');
    const body = document.getElementById('saiChatBody');
    const form = document.getElementById('saiChatForm');
    const input = document.getElementById('saiChatInput');
    const badge = document.getElementById('saiUnreadBadge');

    let isOpen = false;
    let greeted = false;

    function scrollBottom() {
        body.scrollTop = body.scrollHeight;
    }

    function addMessage(sender, htmlText, ctaUrl, ctaLabel) {
        const msg = document.createElement('div');
        msg.className = 'sai-msg sai-msg-' + sender;
        let inner = '<div class="sai-bubble">' + htmlText;
        if (ctaUrl) {
            inner += '<a href="' + escapeHtml(ctaUrl) + '" target="_blank" rel="noopener noreferrer" class="sai-wa-cta">' +
                '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.5 0 .16 5.34.16 11.9c0 2.1.55 4.15 1.59 5.95L0 24l6.31-1.65a11.9 11.9 0 0 0 5.75 1.47h.01c6.55 0 11.89-5.34 11.89-11.9 0-3.18-1.24-6.17-3.44-8.44zM12.07 21.8h-.01a9.88 9.88 0 0 1-5.04-1.38l-.36-.21-3.75.98 1-3.65-.24-.37a9.87 9.87 0 0 1-1.51-5.27c0-5.45 4.44-9.89 9.9-9.89 2.64 0 5.13 1.03 7 2.9a9.83 9.83 0 0 1 2.9 7c0 5.45-4.44 9.89-9.89 9.89zm5.42-7.41c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.16-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.21-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.08-.8.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.22 3.08.15.2 2.1 3.21 5.08 4.5.71.31 1.26.49 1.69.63.71.22 1.36.19 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35z"/></svg>' +
                '<span>' + escapeHtml(ctaLabel || 'Continue on WhatsApp') + '</span>' +
            '</a>';
        }
        inner += '<span class="sai-time">' + escapeHtml(formatTime()) + '</span></div>';
        msg.innerHTML = inner;
        body.appendChild(msg);
        scrollBottom();
    }

    function showTypingThenReply(reply) {
        const typing = document.createElement('div');
        typing.className = 'sai-msg sai-msg-bot sai-typing';
        typing.innerHTML = '<div class="sai-bubble"><span></span><span></span><span></span></div>';
        body.appendChild(typing);
        scrollBottom();

        setTimeout(function () {
            if (typing.parentNode) typing.parentNode.removeChild(typing);
            addMessage('bot', reply.html, reply.ctaUrl, reply.ctaLabel);
        }, 420);
    }


    // ------------------------------------------------------------------
    // Site knowledge: live project data + step-by-step help (English / Manglish)
    // ------------------------------------------------------------------
    function getProjects() {
        return Array.isArray(window.SECRET_AI_PROJECTS) ? window.SECRET_AI_PROJECTS : [];
    }

    function isManglish(t) {
        return /[\u0D00-\u0D7F]|\b(ethra|etra|enganna|engane|enthe|entha|evide|ethil|ithil|chothicha|chodhicha|aanu|anu|undo|ano|anno|paranj\w*|parayu\w*|tharu\w*|venam|ente|njan|nan|cheyy\w*|kaanikku\w*|ariyan|ariyanam|ethinte|ithinte)\b/i.test(t);
    }

    function steps(list) {
        return list.map(function (x, i) { return (i + 1) + '. ' + x; }).join('<br>');
    }

    function goToShowcase() {
        const target = document.getElementById('transformations');
        if (target) setTimeout(function () { target.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 250);
    }

    function openProject(n) {
        const pill = document.querySelector('#numberNavList .number-pill[data-index="' + (n - 1) + '"]');
        if (pill) setTimeout(function () { pill.click(); }, 300);
    }

    function knowledgeReply(raw, t) {
        const ml = isManglish(raw);
        const list = getProjects();
        const n = list.length;
        const imgs = n * 2;

        const hasImgWord = /image|images|photo|photos|picture|pic|project|projects|transformation|transformations|work|works|sample|samples|video/.test(t);
        const askCount = /how\s*many|count|total|number of|ethra|etra|kanakk|ethrayund|ethra\s*und/.test(t);

        // 1) How many images / projects
        if (askCount && (hasImgWord || /^\s*count\s*$/.test(t))) {
            goToShowcase();
            const names = list.map(function (p) { return escapeHtml(p.display_label + ' ' + p.project_name); }).join('<br>');
            return {
                html: ml
                    ? 'Ee site-il ippol <strong>' + n + ' projects</strong> und. Oro projectinum <strong>Before</strong>, <strong>After</strong> ennu 2 image veetham und &mdash; aake <strong>' + imgs + ' images</strong>.<br><br>' + names
                    : 'Right now the showcase has <strong>' + n + ' projects</strong>. Each project has a <strong>Before</strong> and an <strong>After</strong> image, so that is <strong>' + imgs + ' images</strong> in total.<br><br>' + names,
                ctaUrl: waLink('Hello ' + siteName + ', I saw your ' + n + ' transformations and want one for my photo!'),
                ctaLabel: 'Request Similar Edit'
            };
        }

        // 2) Specific project number: "project 3", "prompt of 03", "number 2"
        const numMatch = t.match(/(?:project|number|no\.?|#|image|prompt|tab)\s*0?(\d{1,2})\b|\b0(\d)\b/);
        const num = numMatch ? parseInt(numMatch[1] || numMatch[2], 10) : 0;
        if (num >= 1 && num <= n && /project|number|no\.?|#|image|prompt|tab|\b0\d\b/.test(t)) {
            const p = list[num - 1];
            goToShowcase();
            openProject(num);
            return {
                html: ml
                    ? '<strong>Project ' + escapeHtml(p.display_label) + ' &mdash; ' + escapeHtml(p.project_name) + '</strong> open cheythittund.<br>Prompt copy cheyyan slider-nu thazhe ulla gold <strong>Copy Prompt</strong> button click cheyyuka.<br><br><em>' + escapeHtml(String(p.ai_prompt || '').slice(0, 180)) + '...</em>'
                    : 'Opened <strong>Project ' + escapeHtml(p.display_label) + ' &mdash; ' + escapeHtml(p.project_name) + '</strong>.<br>Click the gold <strong>Copy Prompt</strong> button below the slider to copy its prompt.<br><br><em>' + escapeHtml(String(p.ai_prompt || '').slice(0, 180)) + '...</em>',
                ctaUrl: waLink('Hello ' + siteName + ', I like Project ' + p.display_label + ' (' + p.project_name + '). Can you do something similar for my photo?'),
                ctaLabel: 'Ask About This Project'
            };
        }

        // 3) How to copy a prompt (steps)
        if (/prompt|copy|clipboard|kopy/.test(t) && !/admin|edit|upload|add/.test(t)) {
            goToShowcase();
            return {
                html: ml
                    ? '<strong>Prompt copy cheyyan:</strong><br>' + steps([
                        '<strong>AI Transformations</strong> section-ilekku pokuka.',
                        'Venda project number (<strong>01, 02, 03...</strong>) click cheyyuka.',
                        'Slider-nu thazhe <strong>AI Prompt</strong> box kaanam.',
                        'Gold <strong>Copy Prompt</strong> button click cheyyuka &mdash; prompt copy aayi ennu message varum.',
                        'ChatGPT / Midjourney / Gemini-il paste cheythu ninte photo upload cheythu generate cheyyuka.'
                    ])
                    : '<strong>How to copy a prompt:</strong><br>' + steps([
                        'Go to the <strong>AI Transformations</strong> section.',
                        'Click the project number you like (<strong>01, 02, 03...</strong>).',
                        'Find the <strong>AI Prompt</strong> box just below the slider.',
                        'Click the gold <strong>Copy Prompt</strong> button &mdash; you will see a "copied" confirmation.',
                        'Paste it into ChatGPT, Midjourney or Gemini, upload your own photo, and generate.'
                    ]),
                ctaUrl: waLink('Hello ' + siteName + ', I have a question about one of your AI prompts.'),
                ctaLabel: 'Ask About Prompts'
            };
        }

        // 4) How to use the slider / compare
        if (/slider|compare|comparison|drag|swipe|before.*after|after.*before/.test(t) && /how|enga|use|work|steps|compare|drag/.test(t)) {
            goToShowcase();
            return {
                html: ml
                    ? '<strong>Before / After compare cheyyan:</strong><br>' + steps([
                        'Image-nte mukalil mouse vechu (phone-il viral kondu) <strong>gold line</strong> pidikkuka.',
                        'Idathottum valathottum <strong>drag / swipe</strong> cheyyuka &mdash; Before-um After-um maarum.',
                        'Keyboard-il <strong>&larr; &rarr;</strong> keys use cheyyam.',
                        'Thazhe ulla <strong>After / 50-50 / Before</strong> buttons click cheythum maattam.'
                    ])
                    : '<strong>How to compare Before &amp; After:</strong><br>' + steps([
                        'Grab the <strong>gold divider</strong> on the image with your mouse (or finger on mobile).',
                        '<strong>Drag / swipe</strong> left or right to reveal Before or After.',
                        'You can also use the <strong>&larr; &rarr;</strong> arrow keys.',
                        'Or tap the <strong>After / 50-50 / Before</strong> buttons under the image.'
                    ]),
                ctaUrl: waLink(defaultMsg),
                ctaLabel: 'Chat on WhatsApp'
            };
        }

        // 5) How to switch projects / navigate
        if (/switch|navigate|next|previous|prev|another|other|change|move|thumbnail|tab|see all|view all|list|names/.test(t) && hasImgWord) {
            goToShowcase();
            const names = list.map(function (p) { return escapeHtml(p.display_label + ' ' + p.project_name); }).join('<br>');
            return {
                html: ml
                    ? '<strong>Matte project kaanan:</strong><br>' + steps([
                        'Mukalile numbers (<strong>01 | 02 | 03...</strong>) click cheyyuka.',
                        '<strong>Prev / Next</strong> buttons use cheyyam.',
                        'Thazhe ulla <strong>thumbnail</strong> click cheythalum mathi.'
                    ]) + '<br><br><strong>Projects (' + n + '):</strong><br>' + names
                    : '<strong>How to see other projects:</strong><br>' + steps([
                        'Click a number in the top bar (<strong>01 | 02 | 03...</strong>).',
                        'Use the <strong>Prev / Next</strong> buttons.',
                        'Or click any <strong>thumbnail</strong> in the strip below.'
                    ]) + '<br><br><strong>Projects (' + n + '):</strong><br>' + names,
                ctaUrl: waLink(defaultMsg),
                ctaLabel: 'Chat on WhatsApp'
            };
        }

        // 6) Admin: edit / upload / add project
        if (/admin|login|log in|sign in|upload|add\s*(a\s*)?(new\s*)?(project|image|photo)|edit|delete|remove|replace/.test(t)) {
            return {
                html: ml
                    ? '<strong>Admin-il edit / upload cheyyan:</strong><br>' + steps([
                        'Header-ile <strong>Admin</strong> button click cheythu login cheyyuka.',
                        '<strong>Add project</strong>: name, Before image, After image, AI prompt koduthu Save cheyyuka.',
                        '<strong>Edit</strong>: project-nte Edit click cheythu image / prompt maattam.',
                        '<strong>Close</strong> click cheythal site-il maattam kaanam.'
                    ]) + '<br><em>(Admin login owner-nu mathram.)</em>'
                    : '<strong>How to edit or upload (admin only):</strong><br>' + steps([
                        'Click <strong>Admin</strong> in the header and sign in.',
                        '<strong>Add project</strong>: enter a name, Before image, After image and the AI prompt, then Save.',
                        '<strong>Edit</strong>: press Edit on a project to change its images or prompt.',
                        'Press <strong>Close</strong> to see the changes on the site.'
                    ]) + '<br><em>(Admin login is for the site owner only.)</em>',
                ctaUrl: waLink(defaultMsg),
                ctaLabel: 'Chat on WhatsApp'
            };
        }

        // 7) Share a project link
        if (/share|link to|send.*project|url/.test(t) && hasImgWord) {
            return {
                html: ml
                    ? '<strong>Project share cheyyan:</strong><br>' + steps(['Venda project open cheyyuka.', 'Browser address bar-ile link copy cheyyuka (<code>#project-01</code> pole).', 'Aa link ayakkuka &mdash; aa project thanne thurakkum.'])
                    : '<strong>To share a project:</strong><br>' + steps(['Open the project you want.', 'Copy the link from your browser address bar (it ends with something like <code>#project-01</code>).', 'Send it &mdash; it opens that exact project.']),
                ctaUrl: waLink(defaultMsg),
                ctaLabel: 'Chat on WhatsApp'
            };
        }

        return null;
    }

    function getReply(rawText) {
        const t = String(rawText || '').toLowerCase();

        if (/^(hi|hello|hey|hai|hlo|namaskaram|sugamano|good\s*(morning|afternoon|evening))\b/.test(t.trim())) {
            return {
                html: 'Hello! Welcome to <strong>' + escapeHtml(siteName) + '</strong>. Ask me about our AI transformations, prompts, custom edits, or tap below to chat directly on WhatsApp.',
                ctaUrl: waLink(defaultMsg),
                ctaLabel: 'Chat on WhatsApp'
            };
        }

        const smart = knowledgeReply(String(rawText || ''), t);
        if (smart) return smart;

        if (/transform|gallery|slider|before|after|showcase|project|sunrise|fashion|product|mountain|car|travel/.test(t)) {
            const target = document.getElementById('transformations');
            if (target) {
                setTimeout(function () {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }, 250);
            }
            return {
                html: 'I\'ve scrolled you to our <strong>Before &amp; After Showcase</strong>. Click the numbered tabs (<strong>01 | 02 | 03...</strong>) to switch projects and drag the gold slider left or right to compare.',
                ctaUrl: waLink('Hello ' + siteName + ', I loved your AI transformations and want one for my photo!'),
                ctaLabel: 'Request Similar Edit'
            };
        }

        if (/prompt|copy|how/.test(t)) {
            return {
                html: 'Scroll directly below the comparison slider for any project to view the <strong>exact AI prompt</strong>. Just click the gold <strong>Copy Prompt</strong> button to copy it to your clipboard instantly.',
                ctaUrl: waLink('Hello ' + siteName + ', I have a question about one of your AI prompts.'),
                ctaLabel: 'Ask About Prompts'
            };
        }

        if (/price|cost|rate|charge|custom|order|book|commission|edit|photo|service|work|buy/.test(t)) {
            return {
                html: 'We create custom <strong>AI image transformations</strong> (portraits, fashion, products, landscapes, and automotive shots). Send your photo directly on WhatsApp for quick pricing and turnaround!',
                ctaUrl: waLink('Hello ' + siteName + ', I would like a custom AI photo transformation. Details: ' + rawText),
                ctaLabel: 'Send Photo on WhatsApp'
            };
        }

        if (/contact|insta|instagram|email|mail|phone|number|call|social|link/.test(t)) {
            return {
                html: 'Reach <strong>' + escapeHtml(siteName) + '</strong> anytime:<br>' +
                      '• <strong>Phone / WhatsApp:</strong> <a href="tel:+' + escapeHtml(waDigits) + '" class="sai-inline-link">' + escapeHtml(phone) + '</a><br>' +
                      '• <strong>Email:</strong> <a href="mailto:' + escapeHtml(email) + '" class="sai-inline-link">' + escapeHtml(email) + '</a><br>' +
                      '• <strong>Instagram:</strong> <a href="' + escapeHtml(instagramUrl) + '" target="_blank" rel="noopener noreferrer" class="sai-inline-link">@secret_tech.ai</a>',
                ctaUrl: waLink(defaultMsg),
                ctaLabel: 'Open WhatsApp Chat'
            };
        }

        if (/thank|thanks|ok|okay|cool|nice|super|awesome|adipoli/.test(t)) {
            return {
                html: 'You\'re very welcome! Reach out on WhatsApp anytime you want to transform a photo with <strong>' + escapeHtml(siteName) + '</strong>.',
                ctaUrl: waLink(defaultMsg),
                ctaLabel: 'Message on WhatsApp'
            };
        }

        return {
            html: 'Got your message: <em>"' + escapeHtml(rawText) + '"</em>.<br>Tap below to send it directly to our WhatsApp for a fast personal reply!',
            ctaUrl: waLink('Hello ' + siteName + '! ' + rawText),
            ctaLabel: 'Send on WhatsApp'
        };
    }

    function openChat() {
        isOpen = true;
        win.hidden = false;
        requestAnimationFrame(function () {
            win.classList.add('open');
            launcher.classList.add('open');
        });
        launcher.setAttribute('aria-expanded', 'true');
        if (badge) badge.style.display = 'none';

        if (!greeted) {
            greeted = true;
            addMessage(
                'bot',
                'Welcome to <strong>' + escapeHtml(siteName) + '</strong>! I\'m your AI assistant. Choose a quick option below or type a message to send straight to our WhatsApp.',
                waLink(defaultMsg),
                'Start WhatsApp Chat'
            );
        }
        setTimeout(function () { input.focus(); }, 220);
    }

    function closeChat() {
        isOpen = false;
        win.classList.remove('open');
        launcher.classList.remove('open');
        launcher.setAttribute('aria-expanded', 'false');
        setTimeout(function () {
            if (!isOpen) win.hidden = true;
        }, 220);
    }

    launcher.addEventListener('click', function () {
        if (isOpen) closeChat(); else openChat();
    });
    closeBtn.addEventListener('click', closeChat);

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && isOpen) closeChat();
    });

    // Quick reply chips
    root.querySelectorAll('.sai-chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
            const label = chip.textContent.trim();
            const query = chip.getAttribute('data-query') || label;
            addMessage('user', escapeHtml(label));
            showTypingThenReply(getReply(query));
        });
    });

    // Text input form submit
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        const text = input.value.trim();
        if (!text) return;
        input.value = '';
        addMessage('user', escapeHtml(text));
        showTypingThenReply(getReply(text));
    });
})();
