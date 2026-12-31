iF.SVNAdmin
===========
The iF.SVNAdmin application is a web based GUI to your Subversion authorization 
file. It runs on PHP 8.x (tested up to PHP 8.6) and requires a web server (Apache or PHP-FPM) to be installed. 
The application doesn’t need a database back end or anything similar, it 
completely based on the Subversion authorization- and user authentication file. 


+ Includes LDAP support for users and groups (Provider: ldap)
+ Includes special Active Directory support with nested groups (Provider: ad). Uses the adLDAP library (bundled in `src/`).
  - Upstream source: https://github.com/adLDAP/adLDAP , release tag **v4.0.4** (LGPL-2.1+, `src/adLDAP.php` plus `src/classes/` and `src/collections/`, upstream headers preserved).
  - Local PHP 8.6 compatibility patches are applied and documented in the header comment of `src/adLDAP.php` (curly-brace string offsets, `/e` regex replacement, `utf8_encode()`, `doubleval()`, `ldap_connect()` single-URI form, constructor return value, closed-connection handling, DN/UPN/sAMAccountName bind normalization).


Documentation
-------------
Documentation about installation and configuration can be found on the project homepage.
[http://svnadmin.insanefactory.com/](http://svnadmin.insanefactory.com/)


Who is responsible for this crap?
---------------------------------
&copy; 2009-2025 Manuel Freiholz, [insaneFactory.com](http://www.insanefactory.com/)


Contributions
-------------
- Roy Kaldung <https://github.com/rkaldung> for the specialized Active-Directory integration.
