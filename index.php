<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FoxAI</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { darkMode: 'class' }
    </script>
    <style>
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #4b5563; border-radius: 4px; }
    </style>
</head>
<body class="bg-white dark:bg-[#212121] text-gray-900 dark:text-gray-100 h-screen flex overflow-hidden transition-colors duration-200">
    
    <!-- Auth View -->
    <div id="auth-view" class="flex-1 flex flex-col items-center justify-center">
        <div class="w-full max-w-md p-8 bg-gray-50 dark:bg-[#2f2f2f] rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700">
            <h2 class="text-2xl font-bold mb-6 text-center" id="auth-title">Login to FoxAI</h2>
            <input type="text" id="username" placeholder="Username" class="w-full mb-4 p-3 rounded-xl bg-white dark:bg-[#424242] border border-gray-300 dark:border-gray-600 focus:outline-none focus:border-blue-500">
            <input type="password" id="password" placeholder="Password" class="w-full mb-6 p-3 rounded-xl bg-white dark:bg-[#424242] border border-gray-300 dark:border-gray-600 focus:outline-none focus:border-blue-500" onkeydown="if(event.key==='Enter') handleAuth()">
            <button onclick="handleAuth()" class="w-full py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-semibold transition-colors" id="auth-btn">Login</button>
            <p class="mt-4 text-center text-sm cursor-pointer text-blue-500 hover:text-blue-400" onclick="toggleAuthMode()" id="auth-toggle">Need an account? Register</p>
        </div>
    </div>

    <!-- App View -->
    <div id="app-view" class="hidden flex-1 flex h-full">
        <!-- Sidebar -->
        <div class="w-64 bg-gray-50 dark:bg-[#171717] border-r border-gray-200 dark:border-gray-800 flex flex-col">
            <div class="p-4">
                <button onclick="newChat()" class="w-full py-3 px-4 bg-transparent border border-gray-300 dark:border-gray-700 rounded-xl hover:bg-gray-200 dark:hover:bg-[#2f2f2f] flex items-center gap-2 transition-colors">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                    New Chat
                </button>
            </div>
            <div class="px-4 text-xs font-semibold text-gray-500 mb-2">Chat History</div>
            <div id="chat-list" class="flex-1 overflow-y-auto px-2 space-y-1"></div>
            <div class="p-4 border-t border-gray-200 dark:border-gray-800 flex justify-between items-center">
                <button onclick="toggleTheme()" class="p-2 rounded-lg hover:bg-gray-200 dark:hover:bg-[#2f2f2f] flex items-center gap-2" title="Toggle Theme">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/></svg>
                </button>
                <button onclick="logout()" class="p-2 rounded-lg hover:bg-gray-200 dark:hover:bg-[#2f2f2f] text-red-500 flex items-center gap-2">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
                </button>
            </div>
        </div>

        <!-- Main Chat Area -->
        <div class="flex-1 flex flex-col h-full relative">
            <div id="chat-messages" class="flex-1 overflow-y-auto p-4 md:p-8 space-y-6 pb-32 max-w-4xl mx-auto w-full"></div>
            
            <div class="p-4 md:p-6 bg-white dark:bg-[#212121] border-t border-gray-200 dark:border-gray-800">
                <div class="max-w-3xl mx-auto relative rounded-2xl bg-gray-100 dark:bg-[#2f2f2f] border border-gray-300 dark:border-gray-700 focus-within:border-gray-400 dark:focus-within:border-gray-500 transition-colors shadow-sm">
                    <textarea id="msg-input" class="w-full bg-transparent p-4 pr-14 rounded-2xl focus:outline-none resize-none" rows="1" placeholder="Message FoxAI..." onkeydown="if(event.key==='Enter'&&!event.shiftKey){event.preventDefault();sendMessage();}"></textarea>
                    <button onclick="sendMessage()" class="absolute right-2 bottom-2 p-2 bg-white dark:bg-gray-700 text-gray-900 dark:text-white rounded-xl hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        let isLogin = true;
        let userId = localStorage.getItem('fox_uid');
        let userName = localStorage.getItem('fox_uname') || 'User';
        let currentChatId = null;

        const toggleTheme = () => document.documentElement.classList.toggle('dark');

        if(userId) showApp();

        function toggleAuthMode() {
            isLogin = !isLogin;
            document.getElementById('auth-title').innerText = isLogin ? 'Login to FoxAI' : 'Register for FoxAI';
            document.getElementById('auth-btn').innerText = isLogin ? 'Login' : 'Register';
            document.getElementById('auth-toggle').innerText = isLogin ? 'Need an account? Register' : 'Have an account? Login';
        }

        async function handleAuth() {
            const u = document.getElementById('username').value;
            const p = document.getElementById('password').value;
            if(!u || !p) return alert('Fill the fucking fields.');

            const endpoint = isLogin ? 'api.php?action=login' : 'api.php?action=register';
            const res = await fetch(endpoint, {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({username: u, password: p})
            }).then(r => r.json());

            if(res.error) return alert(res.error);
            
            if(!isLogin) {
                alert('Registered. Now login.');
                toggleAuthMode();
            } else {
                userId = res.id;
                userName = res.username || u;
                localStorage.setItem('fox_uid', userId);
                localStorage.setItem('fox_uname', userName);
                showApp();
            }
        }

        function logout() {
            localStorage.removeItem('fox_uid');
            localStorage.removeItem('fox_uname');
            userId = null;
            userName = 'User';
            document.getElementById('app-view').classList.add('hidden');
            document.getElementById('auth-view').classList.remove('hidden');
            document.getElementById('auth-view').classList.add('flex');
        }

        async function showApp() {
            document.getElementById('auth-view').classList.add('hidden');
            document.getElementById('auth-view').classList.remove('flex');
            document.getElementById('app-view').classList.remove('hidden');
            await loadChats();
            if(!currentChatId) newChat();
        }

        async function loadChats() {
            let chats = [];
            try {
                const res = await fetch('api.php?action=get_chats', {headers: {'X-User-Id': userId}});
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                chats = await res.json();
            } catch (err) {
                alert('Failed to load chats: ' + err.message);
                return;
            }
            const list = document.getElementById('chat-list');
            list.innerHTML = chats.map(c => `
                <div onclick="loadMessages(${c.id})" class="p-3 rounded-xl cursor-pointer hover:bg-gray-200 dark:hover:bg-[#2f2f2f] truncate ${currentChatId === c.id ? 'bg-gray-200 dark:bg-[#2f2f2f]' : ''}">
                    ${c.title}
                </div>
            `).join('');
            if(chats.length > 0 && !currentChatId) loadMessages(chats[0].id);
        }

        async function newChat() {
            const res = await fetch('api.php?action=new_chat', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({uid: userId, title: 'New Session'})
            }).then(r => r.json()).catch(() => ({error: 'Network error'}));

            if (res.error || !res.id) {
                alert(res.error || 'Failed to create a new chat session.');
                return;
            }

            currentChatId = res.id;
            document.getElementById('chat-messages').innerHTML = '';
            loadChats();
        }

        async function loadMessages(cid) {
            currentChatId = cid;
            loadChats();
            const msgs = await fetch(`api.php?action=get_msgs&cid=${cid}`).then(r => r.json());
            const container = document.getElementById('chat-messages');
            container.innerHTML = msgs.map(m => renderMsg(m.sender, m.content)).join('');
            container.scrollTop = container.scrollHeight;
        }

        function renderMsg(sender, text) {
            const isUser = sender !== 'FoxAI';
            const initial = isUser ? sender.charAt(0).toUpperCase() : 'F';
            const iconBg = isUser ? 'bg-gray-300 text-gray-800 dark:bg-gray-700 dark:text-gray-200' : 'bg-blue-600 text-white';
            
            // FOX: Removed the name div, just keeping the avatar and text side-by-side
            return `
                <div class="flex gap-4">
                    <div class="w-8 h-8 rounded-lg ${iconBg} flex items-center justify-center font-bold shrink-0">${initial}</div>
                    <div class="flex-1 pt-1 whitespace-pre-wrap leading-relaxed">${text}</div>
                </div>
            `;
        }

        async function sendMessage() {
            const input = document.getElementById('msg-input');
            const text = input.value.trim();
            if(!text || !currentChatId) return;
            
            input.value = '';
            input.style.height = 'auto';
            
            const container = document.getElementById('chat-messages');
            container.insertAdjacentHTML('beforeend', renderMsg(userName, text));
            container.scrollTop = container.scrollHeight;

            let res = { error: 'Unknown error' };
            try {
                const response = await fetch('api.php?action=send_msg', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({chat_id: currentChatId, sender: userName, content: text})
                });
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }
                res = await response.json();
            } catch (e) {
                console.error('sendMessage error:', e);
                res = { error: 'Request failed', message: e.message };
            }

            const botText = res.reply || (res.error ? `${res.error}${res.message ? ': ' + res.message : ''}` : 'No reply from server');
            container.insertAdjacentHTML('beforeend', renderMsg('FoxAI', botText));
            container.scrollTop = container.scrollHeight;
        }

        const tx = document.getElementById('msg-input');
        tx.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = (this.scrollHeight) + 'px';
        });
    </script>
</body>
</html>