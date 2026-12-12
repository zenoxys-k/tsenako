<?php
/** English texts. Same keys as fr.php ; a missing key falls back to French. */
return [
    // Shared layout
    'app.name'            => 'Tsenako',
    'app.footer'          => 'Tsenako · Store management',
    'a11y.skip'           => 'Skip to content',
    'a11y.main_menu'      => 'Main menu',
    'a11y.breadcrumb'     => 'Breadcrumb',
    'nav.dashboard'       => 'Dashboard',
    'nav.orders'          => 'Orders',
    'nav.products'        => 'Products',
    'nav.categories'      => 'Categories',
    'nav.journal'         => 'Audit log',
    'nav.profile'         => 'My profile',
    'nav.logout'          => 'Log out',
    'nav.login'           => 'Log in',
    'nav.register'        => 'Sign up',
    'nav.home'            => 'Home',
    'flash.success'       => '✔ Success:',
    'flash.error'         => '✖ Error:',
    'flash.info'          => 'ℹ Information:',
    'notice.unverified'   => 'E-mail address not confirmed: read-only access.',
    'notice.resend'       => 'Resend the link',
    'alerts.badge'        => '{count} product(s) with a stock alert',
    'login.required'      => 'Please log in to continue.',

    // Error pages
    'error.403.title'     => 'Access denied',
    'error.403.text'      => "You don't have the rights needed to open this page.",
    'error.404.title'     => 'Page not found',
    'error.404.text'      => 'The requested page does not exist (any more).',
    'error.back_products' => 'Back to products',
    'error.csrf'          => 'Your form has expired and nothing was saved. Go back, reload the page, then try again.',

    // Home
    'home.title'          => 'Home',
    'home.lead'           => "Management of the store's product catalogue.",
    'home.see_products'   => 'See the products',
    'home.register'       => 'Create an account',
    'home.login'          => 'Log in',

    // Main pages (titles and breadcrumbs)
    'products.title'      => 'Products',
    'orders.title.mine'   => 'My orders',
    'orders.title.all'    => 'All orders',
    'dashboard.title'     => 'Dashboard',

    // Login
    'login.title'         => 'Log in',
    'login.email'         => 'E-mail',
    'login.password'      => 'Password',
    'login.forgot'        => 'Forgot your password?',
    'login.submit'        => 'Log in',
    'login.loading'       => 'Logging in…',
    'login.no_account'    => 'No account yet?',
    'login.register_link' => 'Sign up',

    // Profile and preferences
    'profile.title'       => 'My profile',
    'profile.role'        => 'Role',
    'role.admin'          => 'Administrator',
    'role.user'           => 'User',
    'profile.saving'      => 'Saving…',
    'profile.updated'     => 'Profile updated.',
    'prefs.title'         => 'Preferences',
    'prefs.language'      => 'Interface language',
    'prefs.lang.fr'       => 'Français',
    'prefs.lang.en'       => 'English',
    'prefs.notifications' => 'Receive stock notifications (products out of stock or running low)',
    'prefs.save'          => 'Save preferences',
    'prefs.saved'         => 'Preferences saved.',
    'prefs.invalid_lang'  => 'Language not available.',
    'prefs.hint'          => 'These preferences are stored on the server: you get them back on all your devices.',

    // Lost connection (step 4)
    'net.offline'         => 'You are offline. Sending is paused; what you typed is kept.',
    'net.online_again'    => 'Connection restored. You can try again.',
    'net.failed'          => 'The network dropped: your request could not be sent. What you typed is kept.',
    'net.timeout'         => 'The server is taking too long to answer. Your input is kept; try again in a moment.',
    'net.retry'           => 'Try again',
    'net.sending'         => 'Sending…',
    'net.duplicate'       => 'This request had already been saved: nothing was created twice.',
    'net.busy'            => 'This request is already being processed. Wait a moment before checking the result.',
];
