<?php
session_start();

error_reporting(0);
ini_set('display_errors', 0);

// --- 1. THE LOGGER (Updated to ignore UI updates) ---
function write_to_system_log($user, $command) {
    // List of commands that the JavaScript runs automatically
    $ignoreList = ['pwd', 'whoami'];
    
    if (in_array($command, $ignoreList) || empty($command)) {
        return; // Don't log these!
    }

    $logFile = __DIR__ . '/logs/system.log';
    $timestamp = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'];
    $logEntry = "[$timestamp] IP: $ip | USER: $user | CMD: $command" . PHP_EOL;
    
    file_put_contents($logFile, $logEntry, FILE_APPEND);
}

$cmdInput = isset($_GET['cmd']) ? trim($_GET['cmd']) : '';
$currentUser = $_SESSION['user'] ?? 'guest';

// Call the logger
write_to_system_log($currentUser, $cmdInput);

// 1. Expanded File System Initialization
if (!isset($_SESSION['fs'])) {
    $_SESSION['fs'] = [
        'root' => [
            'bin' => ['bash' => 'BIN', 'ls' => 'BIN', 'su' => 'BIN', 'apt' => 'BIN', 'rm' => 'BIN'],
            'boot' => [
                'vmlinuz-5.15.0-generic' => 'KERNEL_IMG',
                'grub' => ['grub.cfg' => 'Boot configuration loaded.']
            ],
            'dev' => ['null' => 'DEV', 'random' => 'DEV', 'sda1' => 'BLOCK_DEV', 'tty0' => 'CHAR_DEV'],
            'etc' => [
                'shadow' => 'root:$6$78291... (Permission Denied)', 
                'hostname' => 'core-node-01',
                'motd' => "UNAUTHORIZED ACCESS PROHIBITED - LOGS ARE BEING MONITORED",
                'network' => ['interfaces' => 'auto lo\niface lo inet loopback'],
                'passwd' => "root:x:0:0:root:/root:/bin/bash\n" .
                            "daemon:x:1:1:daemon:/usr/sbin:/usr/sbin/nologin\n" .
                            "bin:x:2:2:bin:/bin:/usr/sbin/nologin\n" .
                            "sys:x:3:3:sys:/dev:/usr/sbin/nologin\n" .
                            "guest:x:1000:1000:guest,,,:/home/guest:/bin/bash\n" .
                            "admin:x:1001:1001:System Admin,,,:/home/admin:/bin/bash",
              ],
            'home' => [
                'guest' => [
                    'readme.txt' => "System uptime is 99.9%. Report bugs to sysadmin@local.",
                    'projects' => [
                        'web_terminal' => ['index.php' => 'PHP Terminal Source v1.0', 'style.css' => 'Green on Black theme.'],
                        'bot_script.py' => 'import time\nwhile True:\n  print("Running...")'
                    ],
                    'downloads' => ['patch_v4.2.tar.gz' => 'BINARY_DATA_STREAM']
                ],
                'admin' => [
                    'private_key.pem' => "-----BEGIN RSA PRIVATE KEY-----\nMIIEpAIBAAKCAQEA7...",
                    'reminders.txt' => "1. Change root password.\n2. Fix the leak in /var/tmp."
                ]
            ],
            'mnt' => ['external_disk' => []],
            'opt' => ['custom_app' => ['binary' => 'EXEC', 'config.json' => '{"version": "1.0.4"}']],
            'root' => [
                '.bash_history' => "apt update\nrm -rf /tmp/*\ncat /etc/shadow",
                'classified' => ['top_secret.txt' => 'The system is actually running on a toaster.']
            ],
            'usr' => [
                'share' => ['doc' => [], 'man' => []],
                'local' => ['bin' => [], 'lib' => []]
            ],
            'var' => [
                'log' => [
                    'auth.log' => "May 12 20:10:01 sshd: session opened for user guest",
                    'syslog' => "System health: OK",
                    'apache2' => ['access.log' => '127.0.0.1 - - [13/May/2026] "GET / HTTP/1.1" 200']
                ],
                'tmp' => ['session_732' => 'TEMP_DATA', 'crash_dump' => 'CORE_DUMP_0x00FF']
            ]
        ]
    ];
}
if (!isset($_SESSION['cwd'])) $_SESSION['cwd'] = ['root', 'home', 'guest'];
if (!isset($_SESSION['user'])) $_SESSION['user'] = 'guest';

// Helper for FS navigation
function &get_dir_ref(&$fs, $path) {
    $curr = &$fs;
    foreach ($path as $dir) {
        if (isset($curr[$dir])) {
            $curr = &$curr[$dir];
        }
    }
    return $curr;
}
$currentDir = &get_dir_ref($_SESSION['fs'], $_SESSION['cwd']);

$cmdInput = isset($_GET['cmd']) ? trim($_GET['cmd']) : '';
$root_password = "oatmeal-cookie";
$parts = explode(' ', $cmdInput);
$cmd = strtolower($parts[0]);
$arg = isset($parts[1]) ? $parts[1] : '';

$currentDir = &get_dir_ref($_SESSION['fs'], $_SESSION['cwd']);

switch ($cmd) {
    case 'uptime':
        echo " 20:37:42 up 142 days,  4:12,  1 user,  load average: 0.08, 0.03, 0.01";
        break;

    case 'df':
        echo "Filesystem     Size  Used  Avail Use% Mounted on\n";
        echo "/dev/sda1       40G   14G    24G  37% /\n";
        echo "tmpfs          797M  1.1M   796M   1% /run";
        break;

    case 'netstat':
        echo "Active Internet connections (w/o servers)\n";
        echo "Proto Recv-Q Send-Q Local Address           Foreign Address         State\n";
        echo "tcp        0      0 192.168.1.42:443       172.217.1.1:54312      ESTABLISHED";
        break;

    case 'ssh':
        if (!$arg) {
            echo "usage: ssh [user]@[host]";
        } else {
            echo "Connecting to $arg...\n";
            echo "Connection refused by remote host (Firewall Rule 403).";
        }
        break;

    case 'nmap':
        echo "Starting Nmap 7.80 ( https://nmap.org )\n";
        echo "Nmap scan report for localhost (127.0.0.1)\n";
        echo "PORT     STATE  SERVICE\n";
        echo "22/tcp   open   ssh\n";
        echo "80/tcp   open   http\n";
        echo "443/tcp  open   https";
        break;

    case 'history':
        // If you want to track history, you'd save commands to a session array
        echo "1 ls\n2 cd ..\n3 su root\n4 nmap localhost";
        break;

    case 'date':
        echo date('D M d H:i:s T Y');
        break;

    case 'sudo':
        $lecture = "";
        if (!isset($_SESSION['sudo_lectured'])) {
            $_SESSION['sudo_lectured'] = true;
            $lecture = "We trust you have received the usual lecture from the local System\n" .
                       "Administrator. It usually boils down to these three things:\n\n" .
                       "    #1) Respect the privacy of others.\n" .
                       "    #2) Think before you type.\n" .
                       "    #3) With great power comes great responsibility.\n\n";
        }

        // IMPORTANT: Join all parts after 'sudo' into one string
        $fullRequestedCmd = implode(' ', array_slice($parts, 1));
        echo $lecture . "SUDO_PASS_REQUIRED " . $fullRequestedCmd;
        break;

    case 'sudo_auth':
        $submittedPass = $arg;
        // Re-assemble the command after sudo (e.g., "cat shadow")
        $originalCmdInput = isset($parts[2]) ? implode(' ', array_slice($parts, 2)) : '';
        
        if ($submittedPass === "password123") {
            // Step 1: Temporarily elevate to root
            $previousUser = $_SESSION['user'];
            $_SESSION['user'] = 'root';

            // Step 2: Extract the sub-command and its argument
            $subParts = explode(' ', $originalCmdInput);
            $subCmd = strtolower($subParts[0]);
            $subArg = isset($subParts[1]) ? $subParts[1] : '';

            // Step 3: Trigger the logic for that specific command
            // We can just echo what the normal case would have echoed
            if ($subCmd === 'cat') {
                // Since we are now session user 'root', we can just 
                // run a internal check or a simulated response:
                if ($subArg === 'shadow' || $subArg === 'etc/shadow') {
                    echo "root:\$6\$78291\$6hX8... [DECRYPTED] : password123";
                } else {
                    // Fallback for other files
                    echo "Reading $subArg as superuser...\n";
                    // You could include more logic here if needed
                }
            } elseif ($subCmd === 'apt-get') {
                echo "Reading package lists... Done\nBuilding dependency tree... Done\nAll packages are up to date.";
            } else {
                echo "sudo: $subCmd: command not found";
            }

            // Step 4: Revert back to guest so you aren't root forever
            $_SESSION['user'] = $previousUser;

        } else {
            echo "sudo: 1 incorrect password attempt";
        }
        break;
            $submittedPass = $arg;
            
            // This captures everything sent after the password
            $originalCmd = isset($parts[2]) ? implode(' ', array_slice($parts, 2)) : '';

            if ($submittedPass === "password123") {
                
                // LOGIC FOR apt-get update
                if (strpos($originalCmd, 'update') !== false) {
                    echo "Hit:1 http://archive.ubuntu.com/ubuntu jammy InRelease\n";
                    echo "Hit:2 http://archive.ubuntu.com/ubuntu jammy-updates InRelease\n";
                    echo "Get:3 http://security.ubuntu.com/ubuntu jammy-security InRelease\n";
                    echo "Reading package lists... Done\n";
                    echo "72 packages can be upgraded. Run 'apt list --upgradable' to see them.";
                } 
                
                // LOGIC FOR apt-get upgrade
                elseif (strpos($originalCmd, 'upgrade') !== false) {
                    echo "Reading package lists... Done\n";
                    echo "Building dependency tree... Done\n";
                    echo "Calculating upgrade... Done\n";
                    echo "Get:1 http://archive.ubuntu.com/ubuntu libc6 [12.4 MB]\n";
                    echo "Preparing to unpack .../libc6_2.35_amd64.deb ...\n";
                    echo "Unpacking libc6 (2.35) over (2.34) ...\n";
                    echo "Setting up libc6 (2.35) ...\n";
                    echo "Upgrade complete. System is up to date.";
                } 
                else {
                    echo "sudo " . htmlspecialchars($originalCmd) . ": command not found";
                }
            } else {
                echo "sudo: 1 incorrect password attempt";
            }
            break;
    case 'rm':
        if ($arg === '-rf' || $arg === '-rf /*') {
            if ($_SESSION['user'] === 'root') {
                echo "SYSTEM_DESTROYED";
            } else {
                echo "rm: cannot remove '/': Permission denied. (Nice try, kid.)";
            }
        } else {
            // Your existing rm logic for single files
            if (isset($currentDir[$arg])) {
                unset($currentDir[$arg]);
                echo "Removed $arg";
            } else {
                echo "rm: $arg: No such file or directory";
            }
        }
        break;
    case 'reset_system':
        session_destroy();
        echo "System formatting... [OK]\nReload the page to re-initialize.";
        break;

    case 'whoami':
        echo $_SESSION['user'];
        break;

    case 'pwd':
        echo "/" . implode('/', $_SESSION['cwd']);
        break;

case 'ls':
        $targetDir = $currentDir;
        if ($arg && isset($currentDir[$arg]) && is_array($currentDir[$arg])) {
            $targetDir = $currentDir[$arg];
        }

        if (empty($targetDir)) {
            echo "";
        } else {
            foreach ($targetDir as $key => $val) {
                // Check if the item is a directory (array) or a file (string)
                if (is_array($val)) {
                    // Use CSS Class instead of style attribute
                    echo "<span class='fs-directory'>$key/</span>  ";
                } else {
                    echo "<span class='fs-file'>$key</span>  ";
                }
            }
        }
        break;

    case 'cd':
        if ($arg == '..') {
            if (count($_SESSION['cwd']) > 1) array_pop($_SESSION['cwd']);
        } elseif ($arg == '/' || $arg == '~') {
            $_SESSION['cwd'] = ['root'];
        } elseif (isset($currentDir[$arg]) && is_array($currentDir[$arg])) {
            // Permission Check for /root
            if ($arg === 'root' && $_SESSION['user'] !== 'root') {
                echo "bash: cd: $arg: Permission denied";
            } else {
                $_SESSION['cwd'][] = $arg;
            }
        } else {
            echo "bash: cd: $arg: No such directory";
        }
        break;

    case 'su':
        if ($arg === 'root') {
            // This is handled by a special flag for the JS to prompt for password
            echo "AUTH_REQUIRED"; 
        } else {
            echo "su: user $arg does not exist";
        }
        break;

    case 'auth_root':
        // Secret internal command used by JS after password prompt
        if ($arg === $root_password) {
            $_SESSION['user'] = 'root';
            echo "Success: Logged in as root.";
        } else {
            echo "su: Authentication failure";
        }
        break;

    case 'exit':
        if ($_SESSION['user'] === 'root') {
            $_SESSION['user'] = 'guest';
            echo "Logged out to guest.";
        } else {
            echo "Session terminated.";
        }
        break;
    case 'uname':
        echo ($arg === '-a') 
            ? "Linux terminal-vm 5.15.0-101-generic #111-Ubuntu SMP Wed Feb 11 x86_64 GNU/Linux" 
            : "Linux";
        break;
    case 'calc':
        // Simple example: calc 5+5
        // We use preg_replace to ensure only numbers and operators are processed
        $expression = preg_replace('/[^0-9\+\-\*\/\(\)\.]/', '', $arg);
        if ($expression !== '') {
            $result = @file_get_contents("data:text/plain;base64," . base64_encode("<?php echo $expression;")); 
            // A safer way is to use a math library, but for a local project:
            try {
                $compute = eval("return $expression;");
                echo $arg . " = " . $compute;
            } catch (ParseError $e) {
                echo "Error: Invalid expression.";
            }
        }
        break;
    case 'grep':
        // Usage: grep "search_term" filename
        $searchTerm = str_replace(['"', "'"], '', $arg); // Basic cleanup
        $fileName = isset($parts[2]) ? $parts[2] : '';
        
        if (isset($currentDir[$fileName]) && !is_array($currentDir[$fileName])) {
            $content = $currentDir[$fileName];
            $lines = explode("\n", $content);
            $matches = array_filter($lines, function($line) use ($searchTerm) {
                return stripos($line, $searchTerm) !== false;
            });
            
            if (!empty($matches)) {
                // Highlight the match in red for extra realism
                echo str_ireplace($searchTerm, "<span style='color:red'>$searchTerm</span>", implode("\n", $matches));
            }
        } else {
            echo "grep: $fileName: No such file";
        }
        break;

    case 'cat':
        $isRoot = ($_SESSION['user'] === 'root');

        // 1. Check for Real Server Logs (system.log)
        if ($arg === '/var/log/system.log' || $arg === 'logs/system.log') {
            $logPath = __DIR__ . '/logs/system.log';
            if (file_exists($logPath)) {
                $lines = file($logPath);
                echo htmlspecialchars(implode("", array_slice($lines, -20)));
            } else {
                echo "cat: /var/log/system.log: No such file";
            }
        } 
        
        // 2. Check for Simulated Dynamic Logs (syslog)
        elseif ($arg === '/var/log/syslog' || $arg === 'syslog') {
            $events = [
                "[" . date('H:i:s') . "] kernel: [UFW BLOCK] IN=eth0 OUT= MAC=00:...",
                "[" . date('H:i:s', strtotime("-5 minutes")) . "] systemd[1]: Starting Daily Cleanup...",
                "[" . date('H:i:s', strtotime("-12 minutes")) . "] sshd[2121]: Failed password for root from 1.2.3.4",
                "[" . date('H:i:s') . "] CRON[4201]: (root) CMD (python3 /home/guest/bot.py)"
            ];
            echo implode("\n", $events);
        }
        // 2. Simulated Passwd File (The "Hacker" Target)
        elseif ($arg === '/etc/passwd' || $arg === 'etc/passwd' || $arg === 'passwd') {
            // We pull this from the FS array we just updated
            // Assuming $currentDir is correctly set to etc if they are there, 
            // or we can hard-reference it:
            $etc = $_SESSION['fs']['root']['etc'];
            echo htmlspecialchars($etc['passwd']);
        }
        // 3. Check for Virtual Filesystem Files
        elseif (isset($currentDir[$arg])) {
            // Check if it's a directory
            if (is_array($currentDir[$arg])) {
                echo "cat: $arg: Is a directory";
            } 
            // Handle sensitive "shadow" file
            elseif ($arg === 'shadow' || $arg === 'etc/shadow' || $arg === '/etc/shadow') {
                if ($isRoot) {
                    echo "root:\$6\$78291\$6hX8... [DECRYPTED]: oatmeal-cookie";
                } else {
                    echo "cat: $arg: Permission denied (Nice try, guest)";
                }
            } 
            // Standard file output
            else {
                echo htmlspecialchars($currentDir[$arg]);
            }
        } 
        elseif ($arg === '/etc/passwd' || $arg === 'etc/passwd' || $arg === 'passwd') {
            $etc = $_SESSION['fs']['root']['etc'] ?? []; // Fallback to empty array if etc doesn't exist
            if (isset($etc['passwd'])) {
                echo htmlspecialchars($etc['passwd']);
            } else {
                echo "cat: $arg: No such file or directory";
            }
        }
        // 4. Default: File not found
        else {
            echo "cat: $arg: No such file or directory";
        }
        break;

    case 'tail':
        $logPath = __DIR__ . '/logs/system.log';
        if ($arg === '-f' && isset($parts[2]) && strpos($parts[2], 'system.log') !== false) {
            echo "[FOLLOW MODE ACTIVE]\n";
            echo "Press Ctrl+C to exit (Simulated)\n\n";
            
            if (file_exists($logPath)) {
                $lines = file($logPath);
                // Show the last 5 entries to look like a live feed
                echo nl2br(htmlspecialchars(implode("", array_slice($lines, -5))));
            }
        } else {
            echo "usage: tail -f /var/log/system.log";
        }
        break;
    case 'man':
        if (!$arg) {
            echo "What manual page do you want?";
            break;
        }

        switch ($arg) {
            case 'ls':
                echo "LS(1)                          User Commands                         LS(1)\n\n";
                echo "NAME\n       ls - list directory contents\n\n";
                echo "SYNOPSIS\n       ls [DIRECTORY]\n\n";
                echo "DESCRIPTION\n       List information about the FILEs (the current directory by default).\n";
                echo "       Entries are sorted alphabetically. Subdirectories appear in blue.";
                break;

            case 'cd':
                echo "CD(1)                          User Commands                         CD(1)\n\n";
                echo "NAME\n       cd - change the shell working directory\n\n";
                echo "SYNOPSIS\n       cd [DIRECTORY]\n\n";
                echo "DESCRIPTION\n       Change the current directory to DEST. The default DEST is the\n";
                echo "       home directory. '..' moves to the parent directory.";
                break;

            case 'cat':
                echo "CAT(1)                         User Commands                        CAT(1)\n\n";
                echo "NAME\n       cat - concatenate files and print on the standard output\n\n";
                echo "SYNOPSIS\n       cat [FILE]\n\n";
                echo "DESCRIPTION\n       Read the content of FILE and display it in the terminal.\n";
                echo "       Warning: Cannot read directories or binary streams.";
                break;

            case 'sudo':
                echo "SUDO(8)                       System Manager                        SUDO(8)\n\n";
                echo "NAME\n       sudo - execute a command as another user\n\n";
                echo "SYNOPSIS\n       sudo [COMMAND]\n\n";
                echo "DESCRIPTION\n       sudo allows a permitted user to execute a command as the\n";
                echo "       superuser (root). Restricted usage is logged to /var/log/auth.log.";
                break;

            case 'su':
                echo "SU(1)                          User Commands                         SU(1)\n\n";
                echo "NAME\n       su - run a command with substitute user and group ID\n\n";
                echo "SYNOPSIS\n       su [USER]\n\n";
                echo "DESCRIPTION\n       Change the current session to USER. If no USER is specified,\n";
                echo "       it defaults to root and requires a password.";
                break;

            case 'rm':
                echo "RM(1)                          User Commands                         RM(1)\n\n";
                echo "NAME\n       rm - remove files or directories\n\n";
                echo "SYNOPSIS\n       rm [OPTION] [FILE]\n\n";
                echo "DESCRIPTION\n       Remove (unlink) the FILE(s). Use -rf for recursive force.\n";
                echo "       DANGER: rm -rf /* will attempt to destroy the entire system.";
                break;

            case 'ping':
                echo "PING(8)                        System Manager                       PING(8)\n\n";
                echo "NAME\n       ping - send ICMP ECHO_REQUEST to network hosts\n\n";
                echo "SYNOPSIS\n       ping [HOST]\n\n";
                echo "DESCRIPTION\n       Uses the ICMP protocol's mandatory ECHO_REQUEST datagram to\n";
                echo "       elicit an ICMP ECHO_RESPONSE from a host or gateway.";
                break;

            case 'nmap':
                echo "NMAP(1)                        User Commands                        NMAP(1)\n\n";
                echo "NAME\n       nmap - Network exploration tool and security / port scanner\n\n";
                echo "DESCRIPTION\n       Nmap is used to discover hosts and services on a computer network\n";
                echo "       by sending packets and analyzing the responses.";
                break;

            case 'whoami':
                echo "WHOAMI(1)                      User Commands                      WHOAMI(1)\n\n";
                echo "NAME\n       whoami - print effective userid\n\n";
                echo "DESCRIPTION\n       Print the user name associated with the current effective user ID.";
                break;

            case 'pwd':
                echo "PWD(1)                         User Commands                        PWD(1)\n\n";
                echo "NAME\n       pwd - print name of current/working directory\n\n";
                echo "DESCRIPTION\n       Print the full filename of the current working directory.";
                break;

            case 'clear':
                echo "CLEAR(1)                       User Commands                       CLEAR(1)\n\n";
                echo "NAME\n       clear - clear the terminal screen\n\n";
                echo "DESCRIPTION\n       clear clears your screen if this is possible, including its\n";
                echo "       scrollback buffer.";
                break;

            case 'help':
                echo "HELP(1)                        User Commands                        HELP(1)\n\n";
                echo "NAME\n       help - display information about builtin commands\n\n";
                echo "DESCRIPTION\n       Displays a brief summary of available terminal commands.";
                break;

            default:
                echo "No manual entry for " . htmlspecialchars($arg);
                break;
        }
        break;
    case 'scan':
        echo "Scanning local network (192.168.1.0/24)...\n";
        echo "Hold for discovery...\n\n";
        sleep(1);
        echo "192.168.1.1   - Gateway [Online]\n";
        echo "192.168.1.42  - localhost [Online]\n";
        echo "192.168.1.105 - Unknown Device [Online]\n";
        echo "192.168.1.200 - Backup-Server [Offline]";
        break;
    case 'touch':
        if ($arg) {
            $currentDir[$arg] = "File created " . date('H:i:s');
            echo "Created $arg";
        } else {
            echo "touch: missing file operand";
        }
        break;

    case 'mkdir':
        if ($arg) {
            $currentDir[$arg] = [];
            echo "Created directory $arg";
        }
        break;

    case 'rm':
        if (isset($currentDir[$arg])) {
            unset($currentDir[$arg]);
            echo "Removed $arg";
        } else {
            echo "rm: $arg: No such file or directory";
        }
        break;
    case 'host':
    case 'dig':
        if (!$arg) {
            echo "Usage: host <domain>";
        } else {
            $result = dns_get_record($arg, DNS_A);
            if ($result) {
                foreach ($result as $record) {
                    echo $arg . " has address " . $record['ip'] . "\n";
                }
            } else {
                echo "Host $arg not found.";
            }
        }
        break;
    case 'ps':
        echo "  PID TTY          TIME CMD\n";
        echo " 1542 pts/0    00:00:00 bash\n";
        echo " 2031 pts/0    00:00:00 ps\n";
        echo " 0842 ?        00:01:12 systemd";
        break;
    case 'weather':
        // Using a free, no-auth weather API
        $city = $arg ? $arg : "Cleveland";
        $data = @file_get_contents("https://wttr.in/" . urlencode($city) . "?0AT");
        if ($data) {
            echo $data;
        } else {
            echo "Error: Could not connect to weather service.";
        }
        break;
    case 'free':
        echo "              total        used        free      shared  buff/cache   available\n";
        echo "Mem:       16384000     4120000    12264000      250000     1100000    11800000\n";
        echo "Swap:       2048000           0     2048000";
        break;

    case 'ping':
        $target = $arg ? $arg : "8.8.8.8";
        echo "PING $target ($target) 56(84) bytes of data.\n";
        echo "64 bytes from $target: icmp_seq=1 ttl=117 time=" . rand(10, 30) . " ms\n";
        echo "64 bytes from $target: icmp_seq=2 ttl=117 time=" . rand(10, 30) . " ms";
        break;

    case 'whoami':
        echo "guest";
        break;

    case 'help':
        echo "Standard User Commands: ls, cd, pwd, cat, ps, free, uptime, whoami, ping, su, exit, clear";
        break;

    case 'clear':
        echo "COMMAND_CLEAR";
        break;

    case '':
        break;

    default:
        echo "bash: $cmd: command not found";
        break;
}
