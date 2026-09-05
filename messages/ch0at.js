if (!window.__op3MessagesChatLoaded) {
    window.__op3MessagesChatLoaded = true;
const CSRF_TOKEN =
    document.querySelector('meta[name="csrf-token"]')?.content || '';

const GIPHY_API_KEY = document.querySelector('meta[name="giphy-api-key"]')?.content || '';


const messagesBox = document.getElementById('messagesBox');
const chatForm = document.getElementById('chatForm');
const messageInput = document.getElementById('messageInput');
const chatUsers = document.querySelectorAll('.chat-user');
const chatAvatar = document.getElementById('chatAvatar');
const chatTitle = document.getElementById('chatTitle');
const folderToggleBtn = document.getElementById('folderToggleBtn');

let convId = 1;
let chatType = 'general';
let currentOtherUser = null;
let activeReply = null;
let messagesRequestActive = false;
let lastMessagesHtml = '';


function csrfBody(obj = {}) {
    const p = new URLSearchParams(obj);
    p.append('csrf_token', CSRF_TOKEN);
    return p.toString();
}


function loadMessages() {
    if (!messagesBox || messagesRequestActive) return Promise.resolve();

    messagesRequestActive = true;

    let url = `load_messages.php?chat_type=${encodeURIComponent(chatType)}&_=${Date.now()}`;

    if (chatType === 'private' && currentOtherUser) {
        url += `&user_id=${encodeURIComponent(currentOtherUser)}`;
    }

    const isAtBottom =
        messagesBox.scrollHeight - messagesBox.scrollTop <=
        messagesBox.clientHeight + 10;

    const messageRequest = fetch(url)
        .then(res => {
            if (!res.ok) {
                return res.text().then(text => {
                    throw new Error(`load_messages.php returned ${res.status}: ${text}`);
                });
            }

            return res.text();
        })
        .then(html => {
            if (html !== lastMessagesHtml) {
                messagesBox.innerHTML = html;
                lastMessagesHtml = html;
                setupAudioPlayers();
            }

            if (isAtBottom) {
                messagesBox.scrollTop = messagesBox.scrollHeight;
            }
        })
        .catch(err => {
            console.error('Failed to load messages:', err);
            messagesBox.innerHTML = '<p class="picker-error chat-load-error">Messages could not be loaded. Check the browser console for details.</p>';
        })
        .finally(() => {
            messagesRequestActive = false;
        });

    fetch('mark_seen.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: csrfBody({
            conversation_id: convId
        })
    }).catch(err => {
        console.error('mark_seen.php failed:', err);
    });

    return messageRequest;
}

function setupAudioPlayers() {
    if (!messagesBox) return;

    messagesBox.querySelectorAll('[data-audio-player]').forEach(player => {
        const audio = player.querySelector('audio');
        const playButton = player.querySelector('[data-audio-action="play"]');
        const progress = player.querySelector('.audio-progress');
        const timeLabel = player.querySelector('.audio-time');
        if (!audio || !playButton || !progress || !timeLabel || player.dataset.ready) return;

        player.dataset.ready = '1';

        const formatTime = seconds => {
            if (!Number.isFinite(seconds)) return '0:00';
            return `${Math.floor(seconds / 60)}:${String(Math.floor(seconds % 60)).padStart(2, '0')}`;
        };
        const updateProgress = () => {
            const duration = audio.duration || 0;
            progress.value = duration ? (audio.currentTime / duration) * 100 : 0;
            timeLabel.textContent = `${formatTime(audio.currentTime)} / ${formatTime(duration)}`;
        };

        playButton.addEventListener('click', () => {
            if (audio.paused) {
                messagesBox.querySelectorAll('audio').forEach(other => {
                    if (other !== audio) other.pause();
                });
                audio.play().catch(err => console.error('Audio playback failed:', err));
            } else {
                audio.pause();
            }
        });
        player.querySelector('[data-audio-action="back"]')?.addEventListener('click', () => {
            audio.currentTime = Math.max(0, audio.currentTime - 10);
        });
        player.querySelector('[data-audio-action="forward"]')?.addEventListener('click', () => {
            audio.currentTime = Math.min(audio.duration || 0, audio.currentTime + 10);
        });
        progress.addEventListener('input', () => {
            if (audio.duration) audio.currentTime = (Number(progress.value) / 100) * audio.duration;
        });
        audio.addEventListener('loadedmetadata', updateProgress);
        audio.addEventListener('error', () => {
            console.error('Audio could not be decoded:', audio.currentSrc, audio.error);
            timeLabel.textContent = 'Audio unavailable';
        });
        audio.addEventListener('timeupdate', updateProgress);
        audio.addEventListener('play', () => { playButton.textContent = '❚❚'; });
        audio.addEventListener('pause', () => { playButton.textContent = '▶'; });
        audio.addEventListener('ended', () => { playButton.textContent = '▶'; });
    });
}

setInterval(loadMessages, 2000);
loadMessages();


function sendPayload(formData) {
    if (!(formData instanceof FormData)) {
        return Promise.reject(new Error('Invalid FormData'));
    }

    if (!formData.has('csrf_token')) {
        formData.append('csrf_token', CSRF_TOKEN);
    }

    if (!formData.has('conversation_id')) {
        formData.append('conversation_id', String(convId));
    }

    if (
        activeReply &&
        activeReply.id &&
        /^\d+$/.test(String(activeReply.id))
    ) {
        if (!formData.has('reply_to_id')) {
            formData.append(
                'reply_to_id',
                String(activeReply.id)
            );
        }
    }

    return fetch('send_message.php', {
        method: 'POST',
        body: formData,
        credentials: 'same-origin'
    })
        .then(async response => {
            const responseText = await response.text();

            if (!response.ok) {
                console.error(
                    'send_message.php failed:',
                    response.status,
                    responseText
                );

                throw new Error(
                    `Message failed to send (${response.status})`
                );
            }

            if (responseText.trim()) {
                try {
                    const data = JSON.parse(responseText);

                    if (data.success === false || data.status === 'error') {
                        throw new Error(
                            data.message ||
                            data.msg ||
                            'Message was rejected by the server.'
                        );
                    }

                    return data;
                } catch (jsonError) {
                }
            }

            return { success: true };
        })
        .then(async result => {
            await loadMessages();
            return result;
        });
}

if (chatForm) {
    chatForm.addEventListener('submit', e => {
        e.preventDefault();

        const text = messageInput
            ? messageInput.value.trim()
            : '';

        const fileInput = document.getElementById('fileInput');
        const file = fileInput?.files?.[0];

        if (!text && !file) return;

        const fd = new FormData();

        fd.append('content', text);

        if (file) {
            fd.append('file', file);
        }

        sendPayload(fd)
            .then(() => {
                if (messageInput) {
                    messageInput.value = '';
                }

                if (fileInput) {
                    fileInput.value = '';
                }
                clearReply();
            })
            .catch(() => {});
    });
}


const attachBtn = document.getElementById('attachBtn');
const fileInput = document.getElementById('fileInput');

if (attachBtn && fileInput) {
    attachBtn.addEventListener('click', () => {
        fileInput.click();
    });

    fileInput.addEventListener('change', function () {
        if (this.files[0] && chatForm) {
            chatForm.requestSubmit();
        }
    });
}


chatUsers.forEach(user => {
    user.addEventListener('click', () => {
        const userId = user.dataset.userId;

        closeAllPanels();

        if (!userId) {
            chatType = 'general';
            convId = 1;
            currentOtherUser = null;

            const img = user.querySelector('img');
            const span = user.querySelector('span');

            if (img && chatAvatar) {
                chatAvatar.src = img.src;
            }

            if (span && chatTitle) {
                chatTitle.innerText = span.innerText;
            }

            chatUsers.forEach(u => {
                u.classList.remove('active');
            });

            user.classList.add('active');

            if (folderToggleBtn) {
                folderToggleBtn.classList.add('hidden');
            }

            loadMessages();

        } else {
            chatType = 'private';
            currentOtherUser = userId;

            fetch('create_conversation.php', {
                method: 'POST',
                headers: {
                    'Content-Type':
                        'application/x-www-form-urlencoded'
                },
                body: csrfBody({
                    other_user_id: userId
                })
            })
                .then(r => r.json())
                .then(data => {
                    if (!data.conversation_id) {
                        throw new Error(
                            'No conversation_id returned'
                        );
                    }

                    convId = data.conversation_id;

                    const img = user.querySelector('img');
                    const span = user.querySelector('span');

                    if (img && chatAvatar) {
                        chatAvatar.src = img.src;
                    }

                    if (span && chatTitle) {
                        chatTitle.innerText = span.innerText;
                    }

                    chatUsers.forEach(u => {
                        u.classList.remove('active');
                    });

                    user.classList.add('active');

                    if (folderToggleBtn) {
                        folderToggleBtn.classList.remove('hidden');
                    }

                    loadMessages();
                })
                .catch(err => {
                    console.error(
                        'create_conversation.php failed:',
                        err
                    );
                });
        }
    });
});


const recordBtn = document.getElementById('recordBtn');

let mediaRecorder = null;
let audioChunks = [];
let currentAudioStream = null;

function getSupportedAudioMimeType() {
    const mimeTypes = [
        'audio/webm;codecs=opus',
        'audio/webm',
        'audio/ogg;codecs=opus',
        'audio/ogg',
        'audio/mp4'
    ];

    for (const mimeType of mimeTypes) {
        if (
            typeof MediaRecorder !== 'undefined' &&
            typeof MediaRecorder.isTypeSupported === 'function' &&
            MediaRecorder.isTypeSupported(mimeType)
        ) {
            return mimeType;
        }
    }

    return '';
}

function getAudioExtension(mimeType) {
    const type = String(mimeType || '').toLowerCase();

    if (type.includes('ogg')) {
        return 'ogg';
    }

    if (type.includes('mp4')) {
        return 'm4a';
    }

    return 'webm';
}

async function startVoiceRecording() {
    if (!navigator.mediaDevices?.getUserMedia) {
        throw new Error(
            'Microphone recording is not supported by this browser.'
        );
    }

    if (typeof MediaRecorder === 'undefined') {
        throw new Error(
            'MediaRecorder is not supported by this browser.'
        );
    }

    const stream =
        await navigator.mediaDevices.getUserMedia({
            audio: true
        });

    currentAudioStream = stream;

    const mimeType = getSupportedAudioMimeType();

    let recorder;

    try {
        recorder = mimeType
            ? new MediaRecorder(stream, { mimeType })
            : new MediaRecorder(stream);
    } catch (error) {
        stream.getTracks().forEach(track => track.stop());
        currentAudioStream = null;
        throw error;
    }

    mediaRecorder = recorder;
    audioChunks = [];

    recorder.addEventListener('dataavailable', event => {
        if (event.data && event.data.size > 0) {
            audioChunks.push(event.data);
        }
    });

    recorder.addEventListener('stop', async () => {
        try {
            const actualMimeType =
                recorder.mimeType ||
                mimeType ||
                audioChunks[0]?.type ||
                'audio/webm';

            const blob = new Blob(
                audioChunks,
                {
                    type: actualMimeType
                }
            );

            if (!blob.size) {
                alert(
                    'No audio was recorded. Please try again.'
                );
                return;
            }

            const extension =
                getAudioExtension(actualMimeType);

            const filename =
                `voice_message_${Date.now()}.${extension}`;

            const fd = new FormData();

            fd.append(
                'content',
                ''
            );

            fd.append(
                'type',
                'audio'
            );

            fd.append(
                'file',
                blob,
                filename
            );

            await sendPayload(fd);

            clearReply();

        } catch (error) {
            console.error(
                'Voice message send failed:',
                error
            );

            alert(
                'Voice message could not be sent. Check the browser console for details.'
            );
        } finally {
            audioChunks = [];

            if (currentAudioStream) {
                currentAudioStream
                    .getTracks()
                    .forEach(track => track.stop());

                currentAudioStream = null;
            }

            mediaRecorder = null;

            if (recordBtn) {
                recordBtn.textContent = '🎤';
                recordBtn.disabled = false;
            }
        }
    });

    recorder.addEventListener('error', event => {
        console.error(
            'MediaRecorder error:',
            event.error
        );

        if (recordBtn) {
            recordBtn.textContent = '🎤';
            recordBtn.disabled = false;
        }
    });

    recorder.start(250);

    if (recordBtn) {
        recordBtn.textContent = '⏹';
        recordBtn.disabled = false;
    }
}

function stopVoiceRecording() {
    if (
        mediaRecorder &&
        mediaRecorder.state === 'recording'
    ) {
        mediaRecorder.stop();

        if (recordBtn) {
            recordBtn.textContent = '⏳';
            recordBtn.disabled = true;
        }
    }
}

if (recordBtn) {
    recordBtn.addEventListener('click', async () => {
        try {
            if (
                mediaRecorder &&
                mediaRecorder.state === 'recording'
            ) {
                stopVoiceRecording();
                return;
            }

            await startVoiceRecording();

        } catch (error) {
            console.error(
                'Voice recording failed:',
                error
            );

            if (currentAudioStream) {
                currentAudioStream
                    .getTracks()
                    .forEach(track => track.stop());

                currentAudioStream = null;
            }

            mediaRecorder = null;
            audioChunks = [];

            recordBtn.textContent = '🎤';
            recordBtn.disabled = false;

            if (
                error.name === 'NotAllowedError' ||
                error.name === 'PermissionDeniedError'
            ) {
                alert(
                    'Microphone permission was denied. Please allow microphone access and try again.'
                );
            } else {
                alert(
                    'Could not start voice recording: ' +
                    error.message
                );
            }
        }
    });
}


if (messagesBox) {
    messagesBox.addEventListener('click', async e => {

        const replyQuote = e.target.closest('.reply-quote');
        if (replyQuote) {
            const original = messagesBox.querySelector(
                `[data-msg-id="${CSS.escape(replyQuote.dataset.replyTarget)}"]`
            );
            if (original) {
                original.scrollIntoView({ behavior: 'smooth', block: 'center' });
                original.classList.remove('reply-highlight');
                void original.offsetWidth;
                original.classList.add('reply-highlight');
            }
            return;
        }

        const replyBtn = e.target.closest('.reply-btn');
        if (replyBtn) {
            setReply({
                id: replyBtn.dataset.id,
                author: replyBtn.dataset.author || 'User',
                content: replyBtn.dataset.content || 'Message'
            });
            messagesBox.querySelectorAll('.reply-selected').forEach(message => {
                message.classList.remove('reply-selected');
            });
            replyBtn.closest('.message')?.classList.add('reply-selected');
            return;
        }

        const deleteBtn = e.target.closest('.delete-btn');

        if (deleteBtn) {
            if (!confirm('Delete this message?')) return;

            await fetch('delete_message.php', {
                method: 'POST',
                headers: {
                    'Content-Type':
                        'application/x-www-form-urlencoded'
                },
                body: csrfBody({
                    id: deleteBtn.dataset.id
                })
            });

            loadMessages();
            return;
        }

        const editBtn = e.target.closest('.edit-btn');

        if (editBtn) {
            const newText = prompt(
                'Edit your message:'
            );

            if (!newText) return;

            await fetch('edit_message.php', {
                method: 'POST',
                headers: {
                    'Content-Type':
                        'application/x-www-form-urlencoded'
                },
                body: csrfBody({
                    message_id: editBtn.dataset.id,
                    content: newText
                })
            });

            loadMessages();
            return;
        }

        const reactionBtn =
            e.target.closest('.reaction-btn');

        if (reactionBtn) {
            const reactionResponse = await fetch('react_message.php', {
                method: 'POST',
                headers: {
                    'Content-Type':
                        'application/x-www-form-urlencoded'
                },
                body: csrfBody({
                    message_id: reactionBtn.dataset.id,
                    reaction: reactionBtn.dataset.reaction
                })
            });

            if (!reactionResponse.ok) {
                const errorText = await reactionResponse.text();
                console.error('react_message.php failed:', reactionResponse.status, errorText);
                alert('Reaction could not be saved. Check the browser console for details.');
                return;
            }

            loadMessages();
            return;
        }

        const saveBtn =
            e.target.closest('.save-to-folder-btn');

        if (saveBtn) {
            openFolderPicker(
                saveBtn.dataset.msgId,
                saveBtn
            );

            return;
        }
    });
}

function setReply(reply) {
    if (!reply || !reply.id) {
        console.error(
            'Invalid reply target:',
            reply
        );
        return;
    }

    const replyId = String(reply.id);

    if (!/^\d+$/.test(replyId)) {
        console.error(
            'Invalid reply message ID:',
            reply.id
        );
        return;
    }

    activeReply = {
        id: replyId,
        author: String(
            reply.author || 'User'
        ),
        content: String(
            reply.content || 'Message'
        )
    };

    const preview =
        document.getElementById('replyPreview');

    const author =
        document.getElementById('replyAuthor');

    const text =
        document.getElementById('replyText');

    if (preview) {
        preview.classList.remove('hidden');
        preview.style.display = 'flex';
        preview.hidden = false;
    }

    if (author) {
        author.textContent =
            activeReply.author;
    }

    if (text) {
        text.textContent =
            activeReply.content;
    }

    messagesBox
        ?.querySelectorAll('.reply-selected')
        .forEach(message => {
            message.classList.remove(
                'reply-selected'
            );
        });

    messageInput?.focus();
}

function clearReply() {
    activeReply = null;

    const preview =
        document.getElementById('replyPreview');

    if (preview) {
        preview.classList.add('hidden');
        preview.style.display = 'none';
        preview.hidden = true;
    }

    messagesBox
        ?.querySelectorAll('.reply-selected')
        .forEach(message => {
            message.classList.remove(
                'reply-selected'
            );
        });
}

document
    .getElementById('cancelReplyBtn')
    ?.addEventListener(
        'click',
        clearReply
    );

function clearReply() {
    activeReply = null;
    const preview = document.getElementById('replyPreview');
    if (preview) {
        preview.classList.add('hidden');
        preview.style.display = 'none';
        preview.hidden = true;
    }
}

document.getElementById('cancelReplyBtn')?.addEventListener('click', clearReply);




setInterval(() => {
    fetch('update_last_seen.php', {
        method: 'POST',
        headers: {
            'Content-Type':
                'application/x-www-form-urlencoded'
        },
        body: csrfBody({})
    }).catch(err => {
        console.error(
            'update_last_seen.php failed:',
            err
        );
    });
}, 15000);


const panels = {
    gif: document.getElementById('gifPanel'),
    sticker: document.getElementById('stickerPanel'),
    sound: document.getElementById('soundPanel'),
    folder: document.getElementById('folderPanel')
};

function closeAllPanels() {
    Object.values(panels).forEach(panel => {
        if (panel) {
            panel.classList.add('hidden');
            panel.hidden = true;
        }
    });
}

function togglePanel(name) {
    const panel = panels[name];

    if (!panel) return;

    const isOpen = !panel.hidden && !panel.classList.contains('hidden');

    closeAllPanels();

    if (!isOpen) {
        panel.classList.remove('hidden');
        panel.hidden = false;
    }
}

const gifBtn = document.getElementById('gifBtn');
const stickerBtn = document.getElementById('stickerBtn');
const soundBtn = document.getElementById('soundBtn');

if (gifBtn) {
    gifBtn.addEventListener('click', () => {
        togglePanel('gif');
    });
}

if (stickerBtn) {
    stickerBtn.addEventListener('click', () => {
        togglePanel('sticker');
        loadStickers();
    });
}

if (soundBtn) {
    soundBtn.addEventListener('click', () => {
        togglePanel('sound');
        loadSounds();
    });
}

if (folderToggleBtn) {
    folderToggleBtn.addEventListener('click', () => {
        togglePanel('folder');
        loadFolders();
    });
}


let gifDebounce;

const gifSearchInput =
    document.getElementById('gifSearchInput');

const gifResults =
    document.getElementById('gifResults');

if (gifSearchInput) {
    gifSearchInput.addEventListener('input', () => {
        clearTimeout(gifDebounce);

        gifDebounce = setTimeout(() => {
            searchGifs(
                gifSearchInput.value.trim()
            );
        }, 400);
    });
}

function searchGifs(query) {

    if (!gifResults) return;

    if (!GIPHY_API_KEY) {
        gifResults.innerHTML = '<p class="picker-error">GIF search is not configured. Add GIPHY_API_KEY to your local environment.</p>';
        return;
    }

    const endpoint = query
        ? `https://api.giphy.com/v1/gifs/search?api_key=${GIPHY_API_KEY}&q=${encodeURIComponent(query)}&limit=20&rating=pg-13`
        : `https://api.giphy.com/v1/gifs/trending?api_key=${GIPHY_API_KEY}&limit=20&rating=pg-13`;

    fetch(endpoint)
        .then(r => r.json())
        .then(data => {

            gifResults.innerHTML = '';

            (data.data || []).forEach(g => {

                const img =
                    document.createElement('img');

                img.src =
                    g.images.fixed_width_small.url;

                img.loading = 'lazy';

                img.addEventListener('click', () => {

                    const fd = new FormData();

                    fd.append('type', 'gif');

                    fd.append(
                        'gif_url',
                        g.images.original.url
                    );

                    sendPayload(fd).catch(() => {});

                    closeAllPanels();
                });

                gifResults.appendChild(img);
            });
        })
        .catch(err => {
            console.error(
                'Giphy request failed:',
                err
            );

            gifResults.innerHTML =
                '<p class="picker-error">Could not load GIFs.</p>';
        });
}

searchGifs('');


const stickerResults =
    document.getElementById('stickerResults');

let stickerData = {
    pack: [],
    mine: []
};

let activeStickerTab = 'pack';

function loadStickers() {

    if (!stickerResults) return;

    fetch('list_stickers.php')
        .then(r => r.json())
        .then(data => {

            stickerData = data;

            renderStickers();
        })
        .catch(err => {

            console.error(
                'Failed to load stickers:',
                err
            );

            stickerResults.innerHTML =
                '<p class="picker-error">Could not load stickers.</p>';
        });
}

function renderStickers() {

    if (!stickerResults) return;

    stickerResults.innerHTML = '';

    const list =
        stickerData[activeStickerTab] || [];

    if (!list.length) {

        stickerResults.innerHTML =
            `<p class="picker-error">${
                activeStickerTab === 'mine'
                    ? 'No stickers yet — hit + Create.'
                    : 'No stickers here.'
            }</p>`;

        return;
    }

    list.forEach(s => {

        const img =
            document.createElement('img');

        img.src = '../' + s.path;

        img.title = s.name;

        img.addEventListener('click', () => {

            const fd = new FormData();

            fd.append('type', 'sticker');

            fd.append(
                'sticker_path',
                s.path
            );

            sendPayload(fd).catch(() => {});

            closeAllPanels();
        });

        stickerResults.appendChild(img);
    });
}

document
    .querySelectorAll('.picker-tab[data-tab]')
    .forEach(tab => {

        tab.addEventListener('click', () => {

            document
                .querySelectorAll(
                    '.picker-tab[data-tab]'
                )
                .forEach(t => {
                    t.classList.remove('active');
                });

            tab.classList.add('active');

            activeStickerTab =
                tab.dataset.tab;

            renderStickers();
        });
    });


console.log('REACHED STICKER MAKER');

const openStickerMakerBtn =
    document.getElementById('openStickerMaker');

const stickerMakerModal =
    document.getElementById('stickerMakerModal');

const closeStickerMakerBtn =
    document.getElementById('closeStickerMaker');

const stickerCanvas =
    document.getElementById('stickerCanvas');

let sctx = null;

if (stickerCanvas) {
    sctx = stickerCanvas.getContext('2d', {
        willReadFrequently: true
    });
}

let smMode = 'draw';
let drawing = false;
let erasing = false;

console.log(
    'Create button:',
    openStickerMakerBtn
);

console.log(
    'Sticker modal:',
    stickerMakerModal
);

console.log(
    'Sticker canvas:',
    stickerCanvas
);

if (openStickerMakerBtn && stickerMakerModal) {
    openStickerMakerBtn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();

        console.log('CREATE BUTTON CLICKED');
        console.log('Modal BEFORE:', getComputedStyle(stickerMakerModal));

        stickerMakerModal.classList.remove('hidden');

        stickerMakerModal.style.display = 'flex';
        stickerMakerModal.style.position = 'fixed';
        stickerMakerModal.style.top = '0';
        stickerMakerModal.style.left = '0';
        stickerMakerModal.style.width = '100vw';
        stickerMakerModal.style.height = '100vh';
        stickerMakerModal.style.zIndex = '999999';
        stickerMakerModal.style.background = 'rgba(0, 0, 0, 0.85)';
        stickerMakerModal.style.alignItems = 'center';
        stickerMakerModal.style.justifyContent = 'center';

        console.log('Modal AFTER:', getComputedStyle(stickerMakerModal));

        resetCanvas();
    });
}

if (closeStickerMakerBtn) {

    closeStickerMakerBtn.addEventListener(
        'click',
        function (e) {

            e.preventDefault();

            stickerMakerModal.classList.add(
                'hidden'
            );

            stickerMakerModal.style.display =
                'none';
        }
    );
}


function resetCanvas() {

    if (!sctx || !stickerCanvas) {
        return;
    }

    sctx.clearRect(
        0,
        0,
        stickerCanvas.width,
        stickerCanvas.height
    );

    sctx.globalCompositeOperation =
        'source-over';
}


document
    .querySelectorAll('.sm-tab')
    .forEach(tab => {

        tab.addEventListener('click', () => {

            document
                .querySelectorAll('.sm-tab')
                .forEach(t => {
                    t.classList.remove(
                        'active'
                    );
                });

            tab.classList.add('active');

            smMode = tab.dataset.mode;

            const drawTools =
                document.getElementById(
                    'drawTools'
                );

            const uploadTools =
                document.getElementById(
                    'uploadTools'
                );

            if (drawTools) {
                drawTools.classList.toggle(
                    'hidden',
                    smMode !== 'draw'
                );
            }

            if (uploadTools) {
                uploadTools.classList.toggle(
                    'hidden',
                    smMode !== 'upload'
                );
            }

            resetCanvas();
        });
    });


function canvasPos(e) {

    if (!stickerCanvas) {
        return {
            x: 0,
            y: 0
        };
    }

    const rect =
        stickerCanvas.getBoundingClientRect();

    const clientX =
        e.touches
            ? e.touches[0].clientX
            : e.clientX;

    const clientY =
        e.touches
            ? e.touches[0].clientY
            : e.clientY;

    return {
        x:
            (clientX - rect.left) *
            (stickerCanvas.width / rect.width),

        y:
            (clientY - rect.top) *
            (stickerCanvas.height / rect.height)
    };
}


function startDraw(e) {

    if (
        smMode !== 'draw' ||
        !sctx ||
        !stickerCanvas
    ) {
        return;
    }

    drawing = true;

    const p = canvasPos(e);

    sctx.beginPath();

    sctx.moveTo(
        p.x,
        p.y
    );
}

function moveDraw(e) {

    if (
        !drawing ||
        smMode !== 'draw' ||
        !sctx ||
        !stickerCanvas
    ) {
        return;
    }

    const p = canvasPos(e);

    const brushSize =
        document.getElementById(
            'brushSize'
        );

    const brushColor =
        document.getElementById(
            'brushColor'
        );

    sctx.lineCap = 'round';
    sctx.lineJoin = 'round';

    sctx.lineWidth =
        brushSize
            ? brushSize.value
            : 8;

    sctx.globalCompositeOperation =
        erasing
            ? 'destination-out'
            : 'source-over';

    sctx.strokeStyle =
        brushColor
            ? brushColor.value
            : '#ff3b30';

    sctx.lineTo(
        p.x,
        p.y
    );

    sctx.stroke();

    e.preventDefault();
}

function endDraw() {
    drawing = false;
}

if (stickerCanvas) {

    ['mousedown', 'touchstart']
        .forEach(ev => {
            stickerCanvas.addEventListener(
                ev,
                startDraw
            );
        });

    ['mousemove', 'touchmove']
        .forEach(ev => {
            stickerCanvas.addEventListener(
                ev,
                moveDraw
            );
        });

    [
        'mouseup',
        'mouseleave',
        'touchend'
    ].forEach(ev => {
        stickerCanvas.addEventListener(
            ev,
            endDraw
        );
    });
}


const eraserBtn =
    document.getElementById(
        'eraserBtn'
    );

if (eraserBtn) {

    eraserBtn.addEventListener(
        'click',
        function () {

            erasing = !erasing;

            this.classList.toggle(
                'active',
                erasing
            );
        }
    );
}


const clearCanvasBtn =
    document.getElementById(
        'clearCanvasBtn'
    );

if (clearCanvasBtn) {

    clearCanvasBtn.addEventListener(
        'click',
        resetCanvas
    );
}


let uploadedImg = null;

const stickerUploadInput =
    document.getElementById(
        'stickerUploadInput'
    );

if (stickerUploadInput) {

    stickerUploadInput.addEventListener(
        'change',
        function () {

            const file =
                this.files[0];

            if (!file || !stickerCanvas || !sctx) {
                return;
            }

            const img =
                new Image();

            img.onload = () => {

                resetCanvas();

                const scale =
                    Math.min(
                        stickerCanvas.width /
                            img.width,

                        stickerCanvas.height /
                            img.height,

                        1
                    );

                const w =
                    img.width * scale;

                const h =
                    img.height * scale;

                const ox =
                    (stickerCanvas.width - w) /
                    2;

                const oy =
                    (stickerCanvas.height - h) /
                    2;

                sctx.drawImage(
                    img,
                    ox,
                    oy,
                    w,
                    h
                );

                uploadedImg = {
                    ox,
                    oy,
                    w,
                    h
                };

                URL.revokeObjectURL(
                    img.src
                );
            };

            img.src =
                URL.createObjectURL(file);
        }
    );
}


if (stickerCanvas) {

    stickerCanvas.addEventListener(
        'click',
        function (e) {

            if (
                smMode !== 'upload' ||
                !uploadedImg
            ) {
                return;
            }

            const p =
                canvasPos(e);

            const toleranceInput =
                document.getElementById(
                    'bgTolerance'
                );

            const tolerance =
                toleranceInput
                    ? parseInt(
                        toleranceInput.value,
                        10
                    )
                    : 35;

            magicWandRemove(
                Math.round(p.x),
                Math.round(p.y),
                tolerance
            );
        }
    );
}

function magicWandRemove(
    startX,
    startY,
    tolerance
) {

    if (!sctx || !stickerCanvas) {
        return;
    }

    if (
        startX < 0 ||
        startY < 0 ||
        startX >= stickerCanvas.width ||
        startY >= stickerCanvas.height
    ) {
        return;
    }

    const imgData =
        sctx.getImageData(
            0,
            0,
            stickerCanvas.width,
            stickerCanvas.height
        );

    const data =
        imgData.data;

    const w =
        stickerCanvas.width;

    const h =
        stickerCanvas.height;

    const idx = (x, y) =>
        (y * w + x) * 4;

    const startIdx =
        idx(
            startX,
            startY
        );

    const target = [
        data[startIdx],
        data[startIdx + 1],
        data[startIdx + 2]
    ];

    const colorDist = i => {

        return Math.sqrt(
            Math.pow(
                data[i] - target[0],
                2
            ) +
            Math.pow(
                data[i + 1] - target[1],
                2
            ) +
            Math.pow(
                data[i + 2] - target[2],
                2
            )
        );
    };

    const visited =
        new Uint8Array(
            w * h
        );

    const stack = [
        [startX, startY]
    ];

    while (stack.length) {

        const [x, y] =
            stack.pop();

        if (
            x < 0 ||
            y < 0 ||
            x >= w ||
            y >= h
        ) {
            continue;
        }

        const pIndex =
            y * w + x;

        if (visited[pIndex]) {
            continue;
        }

        visited[pIndex] = 1;

        const i =
            pIndex * 4;

        if (
            colorDist(i) <=
            tolerance
        ) {

            data[i + 3] = 0;

            stack.push(
                [x + 1, y],
                [x - 1, y],
                [x, y + 1],
                [x, y - 1]
            );
        }
    }

    sctx.putImageData(
        imgData,
        0,
        0
    );
}


const saveStickerBtn =
    document.getElementById(
        'saveStickerBtn'
    );

if (saveStickerBtn) {

    saveStickerBtn.addEventListener(
        'click',
        () => {

            if (!stickerCanvas) {
                alert(
                    'Sticker canvas is unavailable.'
                );
                return;
            }

            const dataUrl =
                stickerCanvas.toDataURL(
                    'image/png'
                );

            fetch('save_sticker.php', {
                method: 'POST',
                headers: {
                    'Content-Type':
                        'application/json'
                },
                body: JSON.stringify({
                    image: dataUrl,
                    csrf_token: CSRF_TOKEN
                })
            })
                .then(r => r.json())
                .then(res => {

                    if (res.status === 'ok') {

                        if (stickerMakerModal) {

                            stickerMakerModal.classList.add(
                                'hidden'
                            );

                            stickerMakerModal.style.display =
                                'none';
                        }

                        activeStickerTab =
                            'mine';

                        document
                            .querySelectorAll(
                                '.picker-tab[data-tab]'
                            )
                            .forEach(t => {

                                t.classList.toggle(
                                    'active',
                                    t.dataset.tab ===
                                        'mine'
                                );
                            });

                        loadStickers();

                    } else {

                        alert(
                            res.msg ||
                            'Could not save sticker'
                        );
                    }
                })
                .catch(err => {

                    console.error(
                        'save_sticker.php failed:',
                        err
                    );

                    alert(
                        'Could not save sticker.'
                    );
                });
        }
    );
}


const soundResults =
    document.getElementById(
        'soundResults'
    );

function loadSounds() {

    if (!soundResults) return;

    fetch('list_sounds.php')
        .then(r => r.json())
        .then(sounds => {

            soundResults.innerHTML = '';

            if (!sounds.length) {

                soundResults.innerHTML =
                    '<p class="picker-error">No sounds yet — hit + Add sound.</p>';

                return;
            }

            sounds.forEach(s => {

                const btn =
                    document.createElement(
                        'button'
                    );

                btn.type = 'button';

                btn.className =
                    'sound-tile';

                btn.innerHTML =
                    `🔊<span>${escapeHtml(
                        s.label
                    )}</span>`;

                btn.addEventListener(
                    'click',
                    () => {

                        const fd =
                            new FormData();

                        fd.append(
                            'type',
                            'sound_ref'
                        );

                        fd.append(
                            'sound_path',
                            s.path
                        );

                        sendPayload(fd)
                            .catch(() => {});

                        closeAllPanels();
                    }
                );

                soundResults.appendChild(
                    btn
                );
            });
        })
        .catch(err => {

            console.error(
                'Failed to load sounds:',
                err
            );

            soundResults.innerHTML =
                '<p class="picker-error">Could not load sounds.</p>';
        });
}


const soundRecorderModal =
    document.getElementById(
        'soundRecorderModal'
    );

const openSoundRecorder =
    document.getElementById(
        'openSoundRecorder'
    );

const closeSoundRecorder =
    document.getElementById(
        'closeSoundRecorder'
    );

if (
    openSoundRecorder &&
    soundRecorderModal
) {

    openSoundRecorder.addEventListener(
        'click',
        e => {

            e.preventDefault();

            soundRecorderModal.classList.remove(
                'hidden'
            );

            soundRecorderModal.style.display =
                'flex';

            document.getElementById('soundLabelInput')?.focus();
        }
    );
}

if (
    closeSoundRecorder &&
    soundRecorderModal
) {

    closeSoundRecorder.addEventListener(
        'click',
        e => {

            e.preventDefault();

            soundRecorderModal.classList.add(
                'hidden'
            );

            soundRecorderModal.style.display =
                'none';
        }
    );
}

let soundRecorder = null;
let soundChunks = [];
let recordedSoundBlob = null;

const soundRecordBtn =
    document.getElementById(
        'soundRecordBtn'
    );

if (soundRecordBtn) {

    soundRecordBtn.addEventListener(
        'click',
        async function () {

            const status =
                document.getElementById(
                    'soundRecordStatus'
                );

            try {

                if (
                    !soundRecorder ||
                    soundRecorder.state ===
                        'inactive'
                ) {

                    const stream =
                        await navigator.mediaDevices.getUserMedia({
                            audio: true
                        });

                    soundRecorder =
                        new MediaRecorder(
                            stream,
                            {
                                mimeType:
                                    'audio/webm;codecs=opus'
                            }
                        );

                    soundChunks = [];

                    soundRecorder.ondataavailable =
                        e => {

                            if (e.data.size > 0) {
                                soundChunks.push(
                                    e.data
                                );
                            }
                        };

                    soundRecorder.onstop =
                        () => {

                            recordedSoundBlob =
                                new Blob(
                                    soundChunks,
                                    {
                                        type:
                                            'audio/webm'
                                    }
                                );

                            if (status) {
                                status.textContent =
                                    'Recorded ✔';
                            }

                            stream
                                .getTracks()
                                .forEach(
                                    track =>
                                        track.stop()
                                );
                        };

                    soundRecorder.start();

                    this.textContent =
                        '⏹ Stop';

                    if (status) {
                        status.textContent =
                            'Recording…';
                    }

                } else {

                    soundRecorder.stop();

                    this.textContent =
                        '🎤 Record';
                }

            } catch (err) {

                console.error(
                    'Sound recording failed:',
                    err
                );

                alert(
                    'Could not access your microphone.'
                );
            }
        }
    );
}


const saveSoundBtn =
    document.getElementById(
        'saveSoundBtn'
    );

if (saveSoundBtn) {

    saveSoundBtn.addEventListener(
        'click',
        () => {

            const labelInput =
                document.getElementById(
                    'soundLabelInput'
                );

            const soundUploadInput =
                document.getElementById(
                    'soundUploadInput'
                );

            const label =
                labelInput
                    ? labelInput.value.trim()
                    : '';

            const uploadFile =
                soundUploadInput?.files?.[0];

            if (!label) {
                alert('Give it a name');
                return;
            }

            const blob =
                uploadFile ||
                recordedSoundBlob;

            if (!blob) {
                alert(
                    'Record or upload a clip first'
                );
                return;
            }

            const fd =
                new FormData();

            fd.append(
                'label',
                label
            );

            fd.append(
                'sound',
                blob,
                uploadFile
                    ? uploadFile.name
                    : 'clip.webm'
            );

            fd.append(
                'csrf_token',
                CSRF_TOKEN
            );

            fetch('save_sound.php', {
                method: 'POST',
                body: fd
            })
                .then(r => r.json())
                .then(res => {

                    if (res.status === 'ok') {

                        if (soundRecorderModal) {

                            soundRecorderModal.classList.add(
                                'hidden'
                            );

                            soundRecorderModal.style.display =
                                'none';
                        }

                        if (labelInput) {
                            labelInput.value = '';
                        }

                        const status =
                            document.getElementById(
                                'soundRecordStatus'
                            );

                        if (status) {
                            status.textContent =
                                '';
                        }

                        recordedSoundBlob =
                            null;

                        loadSounds();

                    } else {

                        alert(
                            res.msg ||
                            'Could not save sound'
                        );
                    }
                })
                .catch(err => {

                    console.error(
                        'save_sound.php failed:',
                        err
                    );

                    alert(
                        'Could not save sound.'
                    );
                });
        }
    );
}


const folderResults =
    document.getElementById(
        'folderResults'
    );

const folderItemsView =
    document.getElementById(
        'folderItemsView'
    );

function loadFolders() {

    if (
        chatType !== 'private' ||
        !folderResults ||
        !folderItemsView
    ) {
        return;
    }

    folderItemsView.classList.add(
        'hidden'
    );

    folderResults.classList.remove(
        'hidden'
    );

    fetch(
        `list_folders.php?conversation_id=${encodeURIComponent(
            convId
        )}`
    )
        .then(r => r.json())
        .then(folders => {

            folderResults.innerHTML = '';

            if (!folders.length) {

                folderResults.innerHTML =
                    '<p class="picker-error">No folders yet — hit + New folder.</p>';

                return;
            }

            folders.forEach(f => {

                const div =
                    document.createElement(
                        'div'
                    );

                div.className =
                    'folder-tile';

                div.innerHTML = `
                    <span class="folder-icon">📁</span>
                    <span class="folder-name">${escapeHtml(
                        f.name
                    )}</span>
                    <span class="folder-count">${f.count}</span>
                `;

                div.addEventListener(
                    'click',
                    () => {
                        openFolder(
                            f.id,
                            f.name
                        );
                    }
                );

                folderResults.appendChild(
                    div
                );
            });
        })
        .catch(err => {

            console.error(
                'Failed to load folders:',
                err
            );
        });
}


const newFolderBtn =
    document.getElementById(
        'newFolderBtn'
    );

if (newFolderBtn) {

    newFolderBtn.addEventListener(
        'click',
        () => {
            createFolderPrompt(
                loadFolders
            );
        }
    );
}


const backToFolders =
    document.getElementById(
        'backToFolders'
    );

if (backToFolders) {

    backToFolders.addEventListener(
        'click',
        () => {

            if (folderItemsView) {
                folderItemsView.classList.add(
                    'hidden'
                );
            }

            if (folderResults) {
                folderResults.classList.remove(
                    'hidden'
                );
            }
        }
    );
}


function createFolderPrompt(onDone) {

    const name =
        prompt(
            'Folder name (e.g. "Study")'
        );

    if (!name) return;

    fetch('create_folder.php', {
        method: 'POST',
        headers: {
            'Content-Type':
                'application/x-www-form-urlencoded'
        },
        body: csrfBody({
            conversation_id: convId,
            name: name
        })
    })
        .then(r => r.json())
        .then(res => {

            if (
                res.status === 'ok' &&
                onDone
            ) {
                onDone(res);
            }
        })
        .catch(err => {

            console.error(
                'create_folder.php failed:',
                err
            );
        });
}


function openFolder(id, name) {

    if (
        !folderResults ||
        !folderItemsView
    ) {
        return;
    }

    folderResults.classList.add(
        'hidden'
    );

    folderItemsView.classList.remove(
        'hidden'
    );

    const title =
        document.getElementById(
            'folderItemsTitle'
        );

    if (title) {
        title.textContent = name;
    }

    const grid =
        document.getElementById(
            'folderItemsResults'
        );

    if (!grid) return;

    grid.innerHTML =
        'Loading…';

    fetch(
        `list_folder_items.php?folder_id=${encodeURIComponent(
            id
        )}`
    )
        .then(r => r.json())
        .then(items => {

            grid.innerHTML = '';

            if (!items.length) {

                grid.innerHTML =
                    '<p class="picker-error">Empty so far.</p>';

                return;
            }

            items.forEach(it => {

                const row =
                    document.createElement(
                        'div'
                    );

                row.className =
                    'folder-item-row';

                const label =
                    it.name
                        ? escapeHtml(it.name)
                        : escapeHtml(it.type);

                row.innerHTML = `
                    <a href="../${encodeURI(
                        it.path
                    )}" target="_blank">
                        ${label}
                    </a>

                    ${
                        it.size
                            ? `<span>${escapeHtml(
                                  String(it.size)
                              )}</span>`
                            : ''
                    }

                    <button
                        type="button"
                        data-item="${it.item_id}"
                        class="remove-item-btn"
                    >
                        ✕
                    </button>
                `;

                const removeBtn =
                    row.querySelector(
                        '.remove-item-btn'
                    );

                if (removeBtn) {

                    removeBtn.addEventListener(
                        'click',
                        () => {

                            fetch(
                                'remove_from_folder.php',
                                {
                                    method:
                                        'POST',

                                    headers: {
                                        'Content-Type':
                                            'application/x-www-form-urlencoded'
                                    },

                                    body: csrfBody({
                                        item_id:
                                            it.item_id
                                    })
                                }
                            )
                                .then(() => {
                                    openFolder(
                                        id,
                                        name
                                    );
                                });
                        }
                    );
                }

                grid.appendChild(row);
            });
        })
        .catch(err => {

            console.error(
                'Failed to load folder items:',
                err
            );
        });
}


const folderPickerPopover =
    document.getElementById(
        'folderPickerPopover'
    );

let pendingSaveMsgId = null;

function openFolderPicker(
    msgId,
    anchorEl
) {

    if (!folderPickerPopover) {
        return;
    }

    pendingSaveMsgId = msgId;

    const rect =
        anchorEl.getBoundingClientRect();

    folderPickerPopover.style.top =
        `${window.scrollY + rect.bottom + 4}px`;

    folderPickerPopover.style.left =
        `${window.scrollX + rect.left}px`;

    folderPickerPopover.classList.remove(
        'hidden'
    );

    fetch(
        `list_folders.php?conversation_id=${encodeURIComponent(
            convId
        )}`
    )
        .then(r => r.json())
        .then(folders => {

            const list =
                document.getElementById(
                    'folderPickerList'
                );

            if (!list) return;

            list.innerHTML =
                folders.length
                    ? folders
                          .map(
                              f =>
                                  `<button type="button" class="popover-item" data-id="${f.id}">📁 ${escapeHtml(
                                      f.name
                                  )}</button>`
                          )
                          .join('')
                    : '<p class="picker-error">No folders yet</p>';

            list
                .querySelectorAll(
                    '.popover-item'
                )
                .forEach(btn => {

                    btn.addEventListener(
                        'click',
                        () => {

                            fetch(
                                'save_to_folder.php',
                                {
                                    method:
                                        'POST',

                                    headers: {
                                        'Content-Type':
                                            'application/x-www-form-urlencoded'
                                    },

                                    body: csrfBody({
                                        folder_id:
                                            btn.dataset.id,

                                        message_id:
                                            pendingSaveMsgId
                                    })
                                }
                            )
                                .then(() => {

                                    folderPickerPopover.classList.add(
                                        'hidden'
                                    );
                                });
                        }
                    );
                });
        })
        .catch(err => {

            console.error(
                'Failed to load folder picker:',
                err
            );
        });
}


const folderPickerNewBtn =
    document.getElementById(
        'folderPickerNewBtn'
    );

if (folderPickerNewBtn) {

    folderPickerNewBtn.addEventListener(
        'click',
        () => {

            createFolderPrompt(res => {

                fetch(
                    'save_to_folder.php',
                    {
                        method:
                            'POST',

                        headers: {
                            'Content-Type':
                                'application/x-www-form-urlencoded'
                        },

                        body: csrfBody({
                            folder_id:
                                res.id,

                            message_id:
                                pendingSaveMsgId
                        })
                    }
                )
                    .then(() => {

                        if (folderPickerPopover) {
                            folderPickerPopover.classList.add(
                                'hidden'
                            );
                        }
                    });
            });
        }
    );
}


document.addEventListener(
    'click',
    e => {

        if (!folderPickerPopover) {
            return;
        }

        if (
            !folderPickerPopover.contains(
                e.target
            ) &&
            !e.target.closest(
                '.save-to-folder-btn'
            )
        ) {

            folderPickerPopover.classList.add(
                'hidden'
            );
        }
    }
);


function escapeHtml(str) {

    const d =
        document.createElement(
            'div'
        );

    d.textContent =
        String(str ?? '');

    return d.innerHTML;
}

}