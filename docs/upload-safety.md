# Upload safety

What the upload route of each adapter does, and what is left to your app.

## What Blockberg does

- The type is read from the content of the file, never from its name or from what the browser says. JPEG, PNG, GIF and
  WebP are allowed; size and dimensions are limited
- The name is a hash of the content and the extension follows from the type: a PDF that holds PHP code and is called
  `x.php` is stored as `.pdf`. A type Blockberg has no extension for gets `.bin`
- Every upload needs a CSRF token

## What your app has to do

- **Decide who may upload.** Logged in is not the same as author: on a site with customer accounts, ask for a role.
  Laravel and Symfony accept every logged-in user until you do; Yii3 has no login of its own, so it refuses everybody
  until you add yours
- **Don't run scripts from the upload folder**, whatever is in it. With Apache, in a `.htaccess` there or in the
  configuration of the site:

  ```apache
  <FilesMatch "\.(php\d?|phtml|phar)$">
      Require all denied
  </FilesMatch>
  Header set X-Content-Type-Options nosniff
  ```

  With nginx:

  ```nginx
  location ^~ /uploads/ {
      add_header X-Content-Type-Options nosniff;
  }
  ```

  `^~` keeps the rule for `.php` files from being used for this folder
- **Think before you allow SVG.** It can contain scripts, which run when somebody opens the file itself. Clean it, or
  serve it with `Content-Security-Policy: sandbox`
- **Limit how much one user uploads**, when you don't know your users: there is no quota and no rate limit
- **Tell authors that pictures keep their details.** Photos may hold the place where they were taken. Your own
  `MediaStorageInterface` can remove them
