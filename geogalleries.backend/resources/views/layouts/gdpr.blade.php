{{-- GDPR package pages (config/gdpr.php layout.view): its admin pages in the admin portal, the rest on the site. --}}
@extends(request()->routeIs('gdpr.admin.*') ? 'layouts.admin' : 'layouts.app')
