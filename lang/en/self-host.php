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
        'Deploy on Laravel Cloud' => [
            'laravel-cloud' => [
                'title' => 'From your computer to your phone',
                'intro' => 'You’ve just changed the way Logbook shows protein. Now you’re out for lunch, your laptop is closed and you want to see those numbers. A hosted copy gives you a web address you can open from your phone while Laravel Cloud runs the app for you.',
                'steps' => [
                    'Decide whether you need hosting.' => [
                        'If you only use Acara Plate on one computer, you can stop here. Your local copy keeps working without a hosting plan.',
                        'Laravel Cloud runs your copy of the community app. Acara Cloud is a separate service with managed long-term memory. Hosting the community app on Laravel Cloud doesn’t add that feature.',
                    ],
                    'Start with an empty diary.' => [
                        'Deploy the code you customized. Your local meals, account and photos stay on your computer. The online copy will get its own database.',
                        'Decide how much you’re willing to spend each month before creating any resources.',
                    ],
                    'Plan who can sign in.' => [
                        'Acara Plate has a public sign-up page. A private GitHub repository protects your code, but anyone with the web address may still be able to register.',
                        'For a personal copy, have your agent restrict access to your account and test that restriction locally before deploying. Keep paid AI services disconnected until you’ve checked access online.',
                    ],
                ],
                'prompts' => [
                    3 => ['Plan a private deployment', 'Review my Acara Plate project for personal use on Laravel Cloud. Show me how to create my own account while preventing other people from registering or signing in, including through Google. Explain how to test it locally and how I can recover access. Don’t change files, upload anything or spend money yet.'],
                ],
                'outcome' => 'You have a plan for signing in safely from your phone. Keep using sample data until you’ve tested it.',
            ],
            'connect-cloud' => [
                'title' => 'Connect your GitHub repository',
                'intro' => 'Laravel Cloud builds from GitHub. If you changed Logbook on your computer, make sure those changes are in the version you select. The screenshots below use a sample app. You’ll see your own project name.',
                'steps' => [
                    'Prepare a private copy on GitHub.' => [
                        'Create an empty private repository in your own GitHub account. A fork of the public Acara Plate repository would be public too.',
                        'Ask your agent to review the files before you upload them. Keep local settings, keys, database exports, logs and meal photos off GitHub. Confirm your changes are visible in your private repository.',
                    ],
                    'Create the application.' => [
                        'In Laravel Cloud, connect GitHub and grant access to your new repository. Select it, name the app and choose a region near you. Review the plan and charges before you confirm.',
                        'Choose the Laravel PHP runtime with PHP 8.5. Leave static website mode off. Acara Plate needs a running server to save entries and sign you in.',
                    ],
                    'Check the first environment.' => [
                        'An environment is one running copy of the app with its own settings and services. On its overview screen, check the branch against GitHub and review the latest commit.',
                        'Turn off automatic deployments while you set things up. This lets you decide when a change goes live.',
                    ],
                ],
                'prompts' => [
                    1 => ['Review what will go online', 'Check which files and past commits would go to my private GitHub repository. Look for database files, photos, credentials, logs and local settings without showing their contents. Confirm that my Logbook changes are included. Give me the next safe step and wait for my approval before uploading.'],
                ],
                'links' => ['GitHub fork visibility' => 'https://docs.github.com/en/pull-requests/reference/forks'],
                'outcome' => 'The environment shows your repository and the branch containing your changes.',
            ],
            'cloud-resources' => [
                'title' => 'Set up the diary, photos and chat',
                'intro' => 'Use Add resource on the environment canvas. Keep the app and its services in the same region where possible. Review each estimate as you go. You can verify a glass of water before paying for an AI request.',
                'steps' => [
                    'Give Logbook a database.' => [
                        'Attach a new Laravel Serverless Postgres database. It supports pgvector, the extension Acara Plate uses to match foods. The database migration in the deployment step enables the extension.',
                        'Let Laravel Cloud supply the connection settings. A copied database address from your laptop can override them and leave the app trying to reach the wrong database.',
                    ],
                    'Keep meal photos private.' => [
                        'Add a private object storage bucket for photos. Acara Plate reads meal images from a storage connection named s3. Check that this name points to the private bucket. Changing the default storage alone can leave photos on the wrong connection.',
                        'If you publish public images, use a separate public bucket with the disk name s3_public. Ask your agent to check the R2_ settings in config/filesystems.php. Laravel Cloud sets visibility for the whole bucket, so remove any per-file public visibility setting before using it with R2.',
                    ],
                    'Connect the services that deliver replies.' => [
                        'Attach Laravel Valkey, a Redis-compatible service that holds queued work and helps Acara resume a reply if you lose your connection. Set QUEUE_CONNECTION=redis.',
                        'Attach Laravel Cloud WebSockets for Reverb, which sends new text to the screen as Acara replies. Connect it before building so the browser gets the correct address. Keep the secret key out of all VITE_ settings.',
                    ],
                    'Review private settings.' => [
                        'Set APP_ENV=production and APP_DEBUG=false. Use the HTTPS address of your environment for APP_URL. Keep APP_KEY stable and set a separate, permanent PASSKEYS_USER_HANDLE_SECRET before registering passkeys.',
                        'Enter secrets directly in the hosting dashboard. Configure outgoing mail for sign-in and recovery messages. Keep a secure backup of the encryption key separate from your database backups.',
                    ],
                ],
                'links' => [
                    'Serverless Postgres' => 'https://laravel.com/cloud/docs/resources/databases/postgres',
                    'Object storage' => 'https://laravel.com/cloud/docs/resources/object-storage',
                    'WebSockets' => 'https://laravel.com/cloud/docs/resources/websockets',
                ],
                'prompts' => [
                    2 => ['Check where photos go', 'Trace how my copy of Acara Plate saves and reads a meal photo. Compare the s3 and s3_public disks with the Laravel Cloud bucket settings. Flag missing connections and unsupported file permissions. Show only setting names. Help me verify with a sample photo that another account cannot read it.'],
                ],
                'outcome' => 'Your online diary has its own database, a private place for photos and a way to deliver live replies.',
            ],
            'deploy' => [
                'title' => 'Build and deploy Acara Plate',
                'intro' => 'Laravel Cloud gives each command a different job. The build prepares code and browser files. The deploy command updates the database. The worker keeps running after the app opens. Copy each block into its own field.',
                'steps' => [
                    'Prepare the release in Build commands.' => [
                        'Composer installs the PHP packages. The npm commands install the browser tools and build the files your phone will load. Run the optimization step last so the release includes the prepared settings.',
                    ],
                    'Update the database in Deploy commands.' => [
                        'Confirm the environment points to the empty hosted database. This command creates the tables for your first diary and applies later changes before the new version goes live. Back up an existing diary first.',
                    ],
                    'Add a background process.' => [
                        'For a small personal installation, open the app cluster’s background processes and choose Custom worker. Start with one process. It checks both the chat and default queues. Enable the scheduler on the app cluster for recurring work.',
                    ],
                    'Select Deploy and follow the log.' => [
                        'Check that the build finishes and database migrations succeed. When the deployment is live, open the environment’s HTTPS address. Save it to your phone.',
                        'If the build stops, copy the first error after removing private values. Ask your agent to explain that error before you retry.',
                    ],
                ],
                'commandSteps' => [
                    1 => ['Build commands', "composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader\nnpm ci --include=dev --no-audit --no-fund\nnpm run build\nphp artisan optimize"],
                    2 => ['Deploy command', 'php artisan migrate --force'],
                    3 => ['Custom worker', 'php artisan queue:work redis --queue=chat,default --tries=3'],
                ],
                'prompts' => [
                    4 => ['Read the deployment log', 'I’m deploying the community version of Acara Plate to Laravel Cloud. Help me distinguish a build error from a database migration or worker error. Ask for the first redacted error and explain the smallest safe fix. Don’t ask me to paste my environment file or reset a database.'],
                ],
                'links' => [
                    'Laravel PHP deployment guide' => 'https://laravel.com/cloud/docs/deploy-guides/laravel',
                    'Build and deploy commands' => 'https://laravel.com/cloud/docs/deployments',
                    'Workers' => 'https://laravel.com/cloud/docs/workers',
                ],
                'outcome' => 'Your phone can open the hosted sign-in page even when your computer is off.',
            ],
        ],
        'Use Acara Plate on your phone' => [
            'phone' => [
                'title' => 'Try a glass of water away from home',
                'intro' => 'Switch off Wi-Fi on your phone and close your laptop. This is a simple way to catch a bookmark that still points to the copy on your home network.',
                'steps' => [
                    'Check the address and sign in.' => [
                        'Open the secure address from Laravel Cloud in your phone’s browser. Use the account access method you prepared. Expect an empty Logbook on the first visit.',
                    ],
                    'Log a glass of water.' => [
                        'Add 250 mL of water, refresh the page and reopen the same date. Sign in from a second device at the same address. Both should show the entry.',
                        'If you customized your daily totals, check where protein appears on the smaller screen. If you see the old layout, compare the deployed commit with your GitHub branch.',
                    ],
                    'Try the weekly chart.' => [
                        'After checking privacy and enabling an AI provider, enter a few fictional daily step counts. Ask Acara to show the past week in a bar chart with an 8,000-step goal.',
                        'Compare the bars with Logbook. In the sample conversation at the top of this guide, four of the seven days reached the goal. Your result depends on your own entries.',
                    ],
                ],
                'outcome' => 'You can record an entry away from home and see it again on another device.',
            ],
            'maintenance' => [
                'title' => 'Check privacy and practice a restore',
                'intro' => 'Use a photo of an empty plate and a fictional diary entry for these checks. The goal is to prove that you can get them back and that another person can’t read them.',
                'steps' => [
                    'Test the signed-out view.' => [
                        'Copy the address of the saved entry and its photo. Open each in a private browser window while signed out. You should see a sign-in page or an access error.',
                        'Repeat the check with a different test account if you allow multiple users. If either test exposes the entry or photo, stop using the deployment and fix access before adding personal information.',
                    ],
                    'Restore a sample day.' => [
                        'Check how often your database is backed up and how long copies are kept. Arrange a separate backup for the photo bucket. A database backup can contain the location of a photo without the photo itself.',
                        'Restore into a separate test environment with its own storage. Verify that the diary entry and the image both open, then remove the temporary resources when you’re done.',
                    ],
                ],
                'prompts' => [
                    2 => ['Plan a restore test', 'Help me rehearse restoring one fictional day of Acara Plate into a separate test environment. Identify the database, private files and keys I need without reading out any secrets. Estimate extra charges. Stop before creating resources or overwriting data.'],
                ],
                'outcome' => 'You know what a backup covers and how to check access after each update.',
            ],
        ],
        'Costs and lessons' => [
            'hosting-costs' => [
                'title' => 'What will hosting cost?',
                'intro' => 'Hosting depends on how long the app runs, the size of the database and which services you attach. The example below uses the Starter plan after the trial. Move the slider to see how the monthly usage credit changes the total.',
                'steps' => [
                    'Estimate a normal month.' => [
                        'Use the estimates for your app, database, Valkey, WebSockets and file storage. Include any dedicated workers. Enter the combined resource usage in the example above.',
                        'A $5 plan with $5 of included usage still costs $5 in a quiet month. If resources cost $12, the credit covers the first $5 and the remaining $7 brings the bill to $12 before tax.',
                    ],
                    'Track AI costs separately.' => [
                        'Your AI coding agent helps you edit the app. Acara Chat and photo analysis use the provider you configure inside Acara Plate. Check those bills separately from Laravel Cloud.',
                    ],
                    'Set a spending limit.' => [
                        'Set a usage alert before you leave the app running. Check the first week of usage. A sleeping app can still have an active database or stored files.',
                        'If you’re done experimenting, export anything you need and check for unused resources across the organization. Confirm that nothing you want to keep depends on a resource before deleting it.',
                    ],
                ],
                'links' => ['Usage and limits' => 'https://laravel.com/cloud/docs/usage'],
                'outcome' => 'You can compare the cost of access from anywhere with running Acara Plate locally for free.',
            ],
            'clean-build' => [
                'title' => 'What a fresh copy revealed',
                'intro' => 'The local setup uses Bun, so why do the Cloud commands use npm? The answer turned up when we checked what a fresh copy of Acara Plate actually contains.',
                'steps' => [
                    'Compare your folder with GitHub.' => [
                        'A lockfile records the exact versions of the tools used to build the app. Our development folder had a bun.lock file. Git ignores that file, so it was missing from the fresh copy. The public repository includes package-lock.json, which npm can use.',
                    ],
                    'Test with the files Cloud will receive.' => [
                        'We installed the production PHP packages and ran the npm commands above in a clean local copy. The frontend built, Laravel prepared its caches and the database migrations completed on an empty SQLite database.',
                        'That check covers the build and local database setup. On Laravel Cloud, check the Postgres migration log and test the photo bucket and live chat separately.',
                    ],
                ],
                'outcome' => 'If a build works on your laptop but fails online, check which files reached GitHub before changing your server settings.',
            ],
            'chat-troubleshooting' => [
                'title' => 'When the diary works but chat is quiet',
                'intro' => 'Saving water and receiving a live reply exercise different parts of Acara Plate. Logbook can work perfectly while a chat message waits for a worker. Try these checks before changing your AI provider.',
                'steps' => [
                    'Refresh the conversation once.' => [
                        'If a finished answer appears after a refresh, the worker saved it. Check the live connection next. Acara Plate reads its public Reverb address when the browser files are built. After changing that address, rebuild and deploy so the browser gets the new one.',
                    ],
                    'If there’s still no answer, check the worker.' => [
                        'Look for a running worker and read its most recent error. Confirm that the app and worker use the same Redis connection and that the worker listens to both chat and default. A busy queue, missing provider key or spending limit can also delay a reply.',
                    ],
                    'Change one thing and retest.' => [
                        'Send a short new message. Watch for a reply without refreshing, then reopen the conversation to check that it was saved. Avoid resending the same paid request while it’s still processing.',
                    ],
                ],
                'prompts' => [
                    2 => ['Troubleshoot a delayed reply', 'My hosted Acara Plate saves water, but Acara Chat is quiet. Ask whether a reply appears after refresh. Walk me through the worker, Redis and Reverb checks in that order if needed. Use setting names and redacted errors only. Don’t retry paid requests, restart services or change the deployment without asking.'],
                ],
                'outcome' => 'You’ve checked the two parts of a working conversation. Acara saves the answer and your phone receives it while the chat is open.',
            ],
        ],
    ],
];
