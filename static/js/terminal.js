    (function() {
        const input = document.getElementById('cmd');
        const history = document.getElementById('history');
        const promptLabel = document.getElementById('prompt');
        const terminalContainer = document.getElementById('terminal-container');

        if (!input || !history || !promptLabel || !terminalContainer) return;

        let commandHistory = [];
        let historyIndex = -1;

        input.addEventListener('keydown', function(e) {
            // 1. TAB COMPLETION
            if (e.key === 'Tab') {
                e.preventDefault();
                const words = input.value.split(' ');
                const partial = words.pop();
                
                fetch('./terminal.php?cmd=ls')
                    .then(res => res.text())
                    .then(data => {
                        const temp = document.createElement('div');
                        temp.innerHTML = data;
                        const files = Array.from(temp.querySelectorAll('span')).map(s => s.innerText.replace('/', ''));
                        const match = files.find(f => f.startsWith(partial));
                        if (match) {
                            words.push(match);
                            input.value = words.join(' ');
                        }
                    });
            }

            // 2. ARROW LOGIC
            if (e.key === 'ArrowUp') {
                if (historyIndex < commandHistory.length - 1) {
                    historyIndex++;
                    input.value = commandHistory[commandHistory.length - 1 - historyIndex];
                }
            } else if (e.key === 'ArrowDown') {
                if (historyIndex > 0) {
                    historyIndex--;
                    input.value = commandHistory[commandHistory.length - 1 - historyIndex];
                } else {
                    historyIndex = -1;
                    input.value = '';
                }
            }

            // 3. ENTER KEY
            if (e.key === 'Enter') {
                const command = input.value;
                const currentPrompt = promptLabel.innerText;
                
                if (command.trim() !== "") {
                    commandHistory.push(command);
                }
                historyIndex = -1;

                // FIXED: Using pure classes instead of dynamic style tags
                const isCurrentlyRoot = promptLabel.classList.contains('user-root');
                const promptClass = isCurrentlyRoot ? 'user-root' : 'user-guest';

                history.innerHTML += '<div class="history-item"><span class="' + promptClass + '">' + currentPrompt + '</span><span class="history-command">' + command + '</span></div>';
                
                input.value = '';

                fetch('./terminal.php?cmd=' + encodeURIComponent(command))
                    .then(res => res.text())
                    .then(data => {
                        processResponse(data);
                    });
            }
        });

        function processResponse(data) {
            const cleanData = data.trim();

            if (cleanData.includes("SUDO_PASS_REQUIRED")) {
                const parts = cleanData.split("SUDO_PASS_REQUIRED");
                const lecture = parts[0].trim();
                const originalCmd = parts[1].trim();

                if (lecture !== "") {
                    history.innerHTML += '<div class="output output-text">' + lecture + '</div>';
                }

                let pass = prompt("[sudo] password for guest:");
                fetch('./terminal.php?cmd=sudo_auth ' + encodeURIComponent(pass) + ' ' + encodeURIComponent(originalCmd))
                    .then(res => res.text())
                    .then(authData => {
                        if (authData.trim() !== "") {
                            history.innerHTML += '<div class="output output-text">' + authData.trim() + '</div>';
                        }
                        updatePrompt();
                    });
                return;
            }

            if (cleanData === "SYSTEM_DESTROYED") {
                document.body.innerHTML = '';
                document.body.style.backgroundColor = '#000'; // Note: If the server blocks this background color, use document.body.className = 'dark-theme'
                setTimeout(() => {
                    // FIXED: Stripped inline style tag, replaced with purely class layout definitions
                    document.body.innerHTML = '<div class="output output-white panic-container">FATAL: Kernel panic - not syncing: Attempted to kill init!<br>System halted.</div>';
                }, 1500);
                return;
            }

            if (cleanData === "AUTH_REQUIRED") {
                let pass = prompt("Password for root:");
                fetch('./terminal.php?cmd=auth_root ' + encodeURIComponent(pass))
                    .then(res => res.text())
                    .then(authData => {
                        history.innerHTML += '<div class="output output-text">' + authData.trim() + '</div>';
                        updatePrompt();
                    });
                return;
            }

            if (cleanData === "COMMAND_CLEAR") {
                history.innerHTML = '<div class="output output-text">Terminal cleared.</div>';
            } else if (cleanData !== "") {
                history.innerHTML += '<div class="output output-text">' + cleanData + '</div>';
            }

            updatePrompt();
            terminalContainer.scrollTop = terminalContainer.scrollHeight;
        }

        function updatePrompt() {
            Promise.all([
                fetch('./terminal.php?cmd=whoami').then(res => res.text()),
                fetch('./terminal.php?cmd=pwd').then(res => res.text())
            ]).then(([user, pwd]) => {
                const isRoot = (user.trim() === 'root');
                promptLabel.innerText = user.trim() + '@system:' + pwd.trim() + (isRoot ? '#' : '$') + ' ';
                
                // Safely toggles classes instead of trying to pass dynamic style text strings
                if (isRoot) {
                    promptLabel.classList.remove('user-guest');
                    promptLabel.classList.add('user-root');
                } else {
                    promptLabel.classList.remove('user-root');
                    promptLabel.classList.add('user-guest');
                }
            });
        }

        window.addEventListener('load', function() {
            updatePrompt();
            input.focus();
        });
    })();
