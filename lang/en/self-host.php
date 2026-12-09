<?php

declare(strict_types=1);

return [
    'topics' => [
        'Start here' => [
            'costs' => [
                'title' => 'Choose what to try for free',
                'intro' => 'You can run Acara Plate on your own computer for personal use without paying for a hosting plan. Start with a glass of water to see how the daily log works.',
                'steps' => [
                    'Pick a free first task.' => [
                        'Try recording water or sleep in Logbook, your daily diary.',
                        'Skip photo scans and Acara, the health coach, until you know what the AI service charges.',
                    ],
                    'Check the two kinds of AI costs.' => [
                        'Check the price of the coding agent that helps you install the app. Some offer free use with limits.',
                        'Check the separate cost of AI inside Acara Plate. A chat subscription does not automatically pay for photo scans or coaching.',
                    ],
                    'Keep your first copy on your computer.' => [
                        'Choose local setup to use the app while your computer and its services are running.',
                        'Leave online hosting for later if you only need to try the app here.',
                    ],
                ],
                'outcome' => 'You have a first task that needs no paid AI calls. Choose an AI coding agent to set it up.',
                'links' => ['Read the Acara Plate license' => 'https://github.com/acara-app/plate/blob/main/LICENSE'],
            ],
            'choose-agent' => [
                'title' => 'Choose an AI coding agent',
                'intro' => 'An AI coding agent can read and edit files on your computer with your permission. You describe the result you want in a message called a prompt. You only need one of these tools.',
                'steps' => [
                    'Choose the option that fits you.' => [
                        'Try OpenCode Desktop if you want to start without paying. Select a model marked free and review its data policy before sharing anything.',
                        'Choose Claude Code if you already use Claude and your plan includes Code. Open the Code tab in Claude Desktop and select Local.',
                        'Choose Codex if you already use ChatGPT and have Codex access. Sign in to the desktop app and select Codex.',
                    ],
                    'Open an empty folder.' => [
                        'Create a folder named My Acara Plate on your computer.',
                        'Select that folder as the local project in your chosen app. Give it access to just that folder.',
                    ],
                    'Send your first message.' => [
                        'Copy the prompt below and paste it into the message box in your coding agent.',
                        'Check that the reply names My Acara Plate before you let it make changes.',
                    ],
                ],
                'prompts' => [
                    3 => ['Check the folder', 'I’m new to this. Tell me which folder you can work in and whether you can run setup steps on this computer. Check that the folder is empty. Explain anything I need to click in plain language. Don’t install or change anything yet.'],
                ],
                'links' => [
                    'Get OpenCode' => 'https://opencode.ai/download',
                    'Set up Claude Code' => 'https://code.claude.com/docs/en/desktop-quickstart',
                    'Get started with Codex' => 'https://developers.openai.com/codex/quickstart/',
                ],
                'outcome' => 'Your AI coding agent knows where to work. Next, find the official copy of Acara Plate on GitHub.',
            ],
            'github' => [
                'title' => 'Find Acara Plate on GitHub',
                'intro' => 'GitHub is a website where people share software and keep track of changes. A project’s collection of files and history is called a repository, or repo.',
                'steps' => [
                    'Find the official project.' => [
                        'Open the Acara Plate link above and look for acara-app/plate at the top.',
                        'Scroll past the file list to the README, the introduction written by the project team.',
                    ],
                    'Choose a local copy.' => [
                        'Let the setup prompt download the files for you. This is called cloning.',
                        'Skip the Fork button for now. A fork is a separate copy on your GitHub account, and forks of this project are public.',
                    ],
                    'Keep personal files off GitHub.' => [
                        'Use the project address in the next prompt. You can download this public project without a GitHub account.',
                        'Keep passwords, health records and meal photos out of GitHub and coding chats. Use made-up entries while your AI coding agent works in the folder.',
                    ],
                ],
                'links' => [
                    'Acara Plate on GitHub' => 'https://github.com/acara-app/plate',
                    'What is GitHub?' => 'https://docs.github.com/en/get-started/start-your-journey/what-is-github',
                ],
                'outcome' => 'You know where the files come from. Changes on your computer leave the original project untouched. Return to your coding agent to start setup.',
            ],
        ],
        'Run Acara Plate locally' => [
            'install' => [
                'title' => 'Ask your agent to set up Acara Plate',
                'intro' => 'Your coding agent can check your computer, download the app and help you open it in a browser. Open an empty folder called My Acara Plate in the coding agent you chose. The first message only asks for a plan.',
                'steps' => [
                    'Check what you need.' => [
                        'Paste this message into the local project you opened earlier.',
                        'Read the list of missing tools and ask about anything unfamiliar before agreeing to install it.',
                    ],
                    'Start the installation.' => [
                        'Send this second message in the same conversation once you understand the plan.',
                        'Review each permission request. Stop if you see a payment screen or a request to erase existing files.',
                    ],
                    'Open your copy.' => [
                        'Click the local web address your agent gives you. Look for the Acara Plate sign-up page or home page.',
                        'Save the address and the restart instructions. Keep the setup processes running while you try the app.',
                    ],
                ],
                'prompts' => [
                    1 => ['Check my computer', 'I want to run the free personal version of Acara Plate from https://github.com/acara-app/plate on this computer. Read the public setup instructions. Check what is already installed and what is missing for my operating system. Explain each missing tool and any costs. Wait for my approval before changing anything.'],
                    2 => ['Set it up for me', 'Set up Acara Plate on this computer using the plan we reviewed. Download the public main branch from https://github.com/acara-app/plate into this empty folder. Follow the project instructions. Use a fresh local database and keep the app accessible only on this computer. Skip payments, paid AI calls and online hosting. Ask before installing system tools or replacing files. Check that the app opens and give me the link, plus simple steps to stop and reopen it.'],
                ],
                'commands' => "git clone --branch main https://github.com/acara-app/plate.git\ncd plate\ngit switch -c personal-plate\ncp .env.example .env\ntouch database/database.sqlite\ndocker compose up -d\ncomposer setup\ncomposer run dev",
                'technical' => 'For a fresh macOS or Linux setup, install Git, PHP 8.5 with SQLite and PhpRedis, Composer, Bun, Node.js and Docker Compose. Start Docker first. Skip these commands if your agent already installed the app. The setup command generates a new application key and runs migrations.',
                'outcome' => 'When the home page opens, you have a local copy. Create a test account and save your first check-in.',
                'links' => ['Official setup instructions' => 'https://github.com/acara-app/plate#quick-setup'],
            ],
            'sample-day' => [
                'title' => 'Save your first glass of water',
                'intro' => 'A sample entry lets you check that Acara Plate remembers what you save without connecting a paid AI service.',
                'steps' => [
                    'Create a test account.' => [
                        'Sign up on the local page your agent opened using fictional profile details.',
                        'Ask your AI coding agent where to find the local verification message if you need one. Keep the sign-in link private.',
                    ],
                    'Log a glass of water.' => [
                        'Open today in Logbook and note the current water total.',
                        'Add 250 ml once and check that the total goes up by 250 ml.',
                    ],
                    'Check your saved entry.' => [
                        'Refresh the browser and look for the same total.',
                        'Open yesterday to check that the glass belongs to today only.',
                    ],
                ],
                'outcome' => 'If the water total survives a refresh, you can start using daily check-ins. Stop here for a free local diary, or keep going to troubleshoot or add features.',
            ],
            'troubleshoot' => [
                'title' => 'Get help if setup stalls',
                'intro' => 'Ask for a diagnosis before starting over. If a background service stops, the page may stop loading even when your entries are safe.',
                'steps' => [
                    'Describe what happened.' => [
                        'Note the last step that worked and the first thing that looked wrong.',
                        'Share only the error wording after removing names, private links, passwords and health details.',
                    ],
                    'Ask for a small fix.' => [
                        'Paste the prompt in the same project and add the symptom in your own words.',
                        'Review the proposed fix before allowing changes.',
                    ],
                    'Repeat the failed step.' => [
                        'Open the local address again and refresh Logbook.',
                        'Check for your original water entry before adding another one.',
                    ],
                ],
                'prompts' => [
                    2 => ['Find the problem', 'Help me get my existing local Acara Plate working again. Check whether the app and its required services are running. Tell me the likely cause in one sentence and suggest the smallest safe fix. Keep my files and entries. Don’t reset the database, reinstall, print secrets or upload logs. Wait for my approval before making changes.'],
                ],
                'outcome' => 'Once your saved day opens again, keep the working restart steps with your bookmark. Decide whether you want optional AI features.',
            ],
            'services' => [
                'title' => 'Try coaching and meal photos',
                'intro' => 'Acara is your AI health coach. The AI service it uses is separate from the AI coding agent you used for setup. Skip this section if you want to avoid possible charges.',
                'steps' => [
                    'Check what leaves your computer.' => [
                        'Ask which service would receive a meal photo or chat message and what it may store.',
                        'Review its prices and spending controls before connecting it.',
                    ],
                    'Connect only the feature you want.' => [
                        'Ask your AI coding agent to show you where to enter the service’s private access code, often called an API key.',
                        'Enter it yourself in the local settings file. Keep it out of chat, screenshots and GitHub.',
                    ],
                    'Try a fictional example.' => [
                        'Ask Acara for a packed lunch you can make in five minutes, or upload a sample lunch to Snap to Track.',
                        'Review the estimated portions and calories before relying on them. Check the provider’s usage page for charges.',
                    ],
                ],
                'prompts' => [
                    1 => ['Explain the AI costs', 'Check which AI services my copy of Acara Plate uses for coaching and Snap to Track. Explain what each sends, what could cost money and where I can set a budget. Link to the providers’ current pricing. Don’t make paid requests or read out any private keys.'],
                    2 => ['Guide me through connection', 'Ask which feature I want to enable. Walk me through entering my own key privately, one step at a time. Check that the background services for that feature are working without displaying keys or using real health data. Ask before sending a test that could cost money.'],
                ],
                'outcome' => 'You can now decide whether the result is worth the cost. Keep the features you use and try one small change to your daily routine.',
            ],
        ],
        'Make it yours' => [
            'premium' => [
                'title' => 'Hide unwanted upgrade messages',
                'intro' => 'A fresh personal copy already works without setting up payments. If you see an invitation to upgrade, ask your AI coding agent to check it first. You can skip this guide if nothing is in the way.',
                'steps' => [
                    'Find the message.' => [
                        'Open your own local copy and note where the offer appears.',
                        'Paste this first prompt into the coding agent that installed Acara Plate.',
                    ],
                    'Choose what to hide.' => [
                        'Read the list your AI coding agent returns. Skip the next prompt if it finds no offers.',
                        'Name the messages you want to hide and send the follow-up in the same conversation.',
                    ],
                    'Check your personal copy.' => [
                        'Reopen the screen and check that the selected offer is gone.',
                        'Sign out and confirm that your private diary still requires a login.',
                    ],
                ],
                'prompts' => [
                    1 => ['Check for upgrade messages', 'I use Acara Plate just for myself. Check whether my local copy shows prices, subscription offers or upgrade buttons. Tell me where they appear and which ones I can safely hide. Explain any costs that would still apply. Leave everything unchanged for now.'],
                    2 => ['Hide the messages', 'Hide only the offers I picked on my personal copy when payments are turned off. Leave sign-in, privacy protections, usage limits and payment handling intact. Keep my saved entries. Test the change with sample data, then tell me where to look and how to undo it.'],
                ],
                'outcome' => 'Your personal screens should now show only the offers you chose to keep. Check your AI provider’s budget separately, since hiding a message cannot change its fees.',
            ],
            'logbook' => [
                'title' => 'Show protein beside calories',
                'intro' => 'If you check protein and calories together, ask your AI coding agent to put them on the same line in Logbook. You can use the same approach for other layout changes.',
                'steps' => [
                    'Choose the screen.' => [
                        'Open a sample day in Logbook and note where the two numbers appear.',
                        'Decide which number you prefer to see first.',
                    ],
                    'Describe your preferred layout.' => [
                        'Edit the prompt below if you want protein first.',
                        'Send it to your coding agent and review the preview before accepting the change.',
                    ],
                    'Compare two days.' => [
                        'Check the same day again to confirm the numbers stayed the same.',
                        'Try an empty day in a narrow browser window to check that the labels fit.',
                    ],
                ],
                'prompts' => [
                    2 => ['Rearrange my daily totals', 'In my Acara Plate Logbook, show daily calories in kcal beside protein in grams. Make both easy to read on a phone. Use the existing numbers and keep the calculations and saved entries unchanged. Show me a preview with sample data, including an empty day. Tell me how to put it back.'],
                ],
                'outcome' => 'You can see both totals together. Keep the change if the values match, or ask your AI coding agent to restore the previous layout.',
            ],
            'coach' => [
                'title' => 'Get lunch ideas that fit your day',
                'intro' => 'Try asking Acara directly before changing the app. A single chat may be all you need for a quick lunch idea.',
                'steps' => [
                    'Try a one-time request.' => [
                        'Open a chat with Acara if you have enabled AI and accepted the cost.',
                        'Paste this message into the coach chat and adjust the time or equipment to suit you.',
                    ],
                    'Make the format repeatable.' => [
                        'Skip this step if you only wanted today’s lunch.',
                        'Switch back to your coding agent for the second prompt if you want this format for future packed-lunch requests.',
                    ],
                    'Check the result.' => [
                        'Try another packed-lunch request in a new chat with Acara.',
                        'Ask a water question to check that the lunch format stays out of unrelated answers.',
                    ],
                ],
                'prompts' => [
                    1 => ['Ask Acara in the coach chat', 'Give me two packed lunches I can make in five minutes without a microwave. List the ingredients, prep time and one easy swap for each.'],
                    2 => ['Ask your coding agent', 'For quick packed-lunch questions in Acara Plate, have the coach suggest two options with prep time and one ingredient swap each. Respect exclusions and available equipment. Keep safety guidance and other answers unchanged. Test with fictional examples without paid calls. Show me how to review and undo the change.'],
                ],
                'outcome' => 'You have a lunch request you can reuse. Save it for your next chat or keep the new format if it works for you.',
            ],
            'undo' => [
                'title' => 'Review or undo a change',
                'intro' => 'Keep control of your copy by checking one change at a time. Your AI coding agent can explain what changed and take back a specific edit.',
                'steps' => [
                    'Review the latest edit.' => [
                        'Open the same coding agent conversation where you requested the change.',
                        'Ask for a plain-language summary and a way to check the result.',
                    ],
                    'Choose what to keep.' => [
                        'Keep the change if your sample day looks right.',
                        'Use the second prompt only if you want to reverse the last edit.',
                    ],
                    'Recheck your diary.' => [
                        'Refresh your browser and revisit the screen you changed.',
                        'Confirm that your water total and earlier changes are still there.',
                    ],
                ],
                'prompts' => [
                    1 => ['Review my changes', 'Summarize the last change you made to Acara Plate in everyday language. Give me three things to check in my browser. Explain what could go wrong and how to undo just that change. Don’t edit anything.'],
                    2 => ['Undo one edit', 'Undo only your last change to Acara Plate. Keep my earlier edits, personal settings and diary entries. If you can’t separate your change safely, stop and explain why. Check the result and tell me which page to reopen.'],
                ],
                'outcome' => 'You have a version you can return to. Keep using it on your computer or explore online access if you need it.',
            ],
        ],
        'Optional online hosting' => [
            'laravel-cloud' => [
                'title' => 'Decide whether to use Laravel Cloud',
                'intro' => 'Laravel Cloud can keep Acara Plate running when your computer is off. It manages the server for you and can cost money. It is separate from Acara Cloud, which includes managed long-term memory.',
                'steps' => [
                    'Decide who needs access.' => [
                        'Stay local if you only want to use this computer.',
                        'Plan how to limit access to your own account before putting a personal diary online.',
                    ],
                    'Prepare a copy for hosting.' => [
                        'Ask your AI coding agent to check what would be shared before connecting GitHub.',
                        'Use a separate private repository for personal changes you want to keep private. A public fork makes its files visible to everyone.',
                    ],
                    'Connect your project.' => [
                        'Follow the Laravel Cloud quickstart to connect GitHub and select your reviewed repository and branch, the version of the files you want to run.',
                        'Choose a region and check the estimated cost of the app and its services before creating them.',
                    ],
                ],
                'prompts' => [
                    2 => ['Plan online access', 'I’m considering Laravel Cloud for my personal Acara Plate. Explain how to put only the app code in a private GitHub repository. Check for files that should stay on my computer without showing their contents. Explain how to keep access private, which services cost money and how to stop charges later. Don’t upload anything, create resources or spend money.'],
                ],
                'links' => [
                    'Laravel Cloud quickstart' => 'https://laravel.com/cloud/docs/quickstart',
                    'GitHub fork visibility' => 'https://docs.github.com/en/pull-requests/reference/forks',
                ],
                'outcome' => 'You know what running online involves. Continue only once the access plan and estimated cost work for you.',
            ],
            'deploy' => [
                'title' => 'Put your copy online',
                'intro' => 'A deployment puts a version of Acara Plate on your hosted server. Start with an empty diary so you can check privacy before entering real information.',
                'steps' => [
                    'Prepare the services.' => [
                        'Ask your coding agent to walk you through the Cloud dashboard one screen at a time.',
                        'Review the services for storing entries, protecting photos and running background tasks such as coaching replies.',
                    ],
                    'Review the settings.' => [
                        'Enter passwords and private keys yourself in the hosting dashboard.',
                        'Check that only the intended users can reach the app. Keep paid AI features off while you verify access.',
                    ],
                    'Start the deployment.' => [
                        'Select Deploy in Laravel Cloud once you understand the settings and charges.',
                        'Open the secure web address after the deployment succeeds. Your local diary stays on your computer.',
                    ],
                ],
                'prompts' => [
                    1 => ['Walk me through hosting', 'Use the current Laravel Cloud instructions and my Acara Plate project to guide me through a first deployment. Explain the database, private photo storage, live replies and background tasks in plain language. Give me one screen at a time and tell me what to enter privately. Stop before any purchase, public access or deployment. Never copy my local diary or private keys.'],
                ],
                'technical' => 'Use PHP 8.5, Postgres with pgvector, Redis and Reverb. Match the R2_ settings to separate private and public buckets. Check APP_ENV=production, APP_DEBUG=false, a stable APP_KEY, the HTTPS APP_URL, PASSKEYS_USER_HANDLE_SECRET and mail settings. Set public Reverb values before building. Run php artisan migrate --force as the deploy command. Set QUEUE_CONNECTION=redis, run php artisan queue:work redis --queue=chat,default --tries=3 and enable the scheduler.',
                'commands' => "composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader\nbun install --frozen-lockfile\nbun run build\nphp artisan optimize",
                'links' => ['Laravel deployment settings' => 'https://laravel.com/cloud/docs/deploy-guides/laravel'],
                'outcome' => 'Your hosted copy has its own web address. Check access and backups before saving personal entries.',
            ],
            'maintenance' => [
                'title' => 'Check privacy and backups',
                'intro' => 'Test whether you can recover your diary and keep other people out. Use fictional entries until both checks pass.',
                'steps' => [
                    'Test who can see your diary.' => [
                        'Save a sample entry and open its address in a private browser window while signed out.',
                        'Check that strangers cannot read the entry or use your paid features. Restrict access if either check fails.',
                    ],
                    'Practice restoring a backup.' => [
                        'Schedule backups of entries and private photos. Store the encryption key separately in a safe place.',
                        'Restore a backup to a separate test copy and look for the sample entry and its photo.',
                    ],
                    'Review changes each month.' => [
                        'Check your hosting and AI bills for unexpected usage.',
                        'Ask your agent to test available updates on a separate copy before changing the one you use.',
                    ],
                ],
                'outcome' => 'You have checked privacy and recovery. Set a monthly reminder to review bills, updates and backups.',
            ],
        ],
    ],
];
