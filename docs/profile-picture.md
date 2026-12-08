# Profile picture feature

The user can upload a picture from their device as their profile picture. If they have no picture, the circle shows the **first letter of their name in capital** (for example "reda" → **R**) instead of "FT".

## 1. How it works for the user

- On the **Profile** page, under the circle:
  - **Change** (green): opens the file chooser. The picture shows right away, cut to the circle (not stretched).
  - **Remove** (red): only shown when there is a picture. The first letter shows again.
- Allowed: **JPG, PNG, GIF, WEBP**, max **2 MB**. Otherwise an error shows under the buttons.
- The picture is saved on the server, so it shows on any device the user logs in from (on the **Home** and **Profile** pages).

## 2. Where the pictures are saved

The pictures are saved as **files**, not in the database:

```
src/Backend/uploads/profile_pictures/<user id>.<extension>     (ex: 12.png)
```

- The folder is created the first time a picture is uploaded, with a `.htaccess` (`Require all denied`), so Apache does not show the pictures directly. Only `picture.php` shows them, and only to the logged-in user.
- The folder is **git-ignored**, so the users' pictures are never committed.
- **No change to the database** (`FT.SQL`), so nobody has to re-import it.
- The database does not know about the picture, so deleting an account removes the picture by hand (in `delete_account.php`).

## 3. Backend

### New files

| File | Method | What it does |
|---|---|---|
| `includes/pictures.php` | - | Shared code: the folder, the max size (2 MB), the allowed types, `find_profile_picture()`, `delete_profile_picture()`, `create_profile_pictures_folder()`. |
| `Profile/picture.php` | GET | Sends the picture of the logged-in user (the image itself, not JSON). `404` if there is no picture, `401` if not logged in. |
| `Profile/upload_picture.php` | POST | Field `picture` (a file). Checks the size and the **real type from the file contents** (not its name), removes the old picture, and saves the new one. |
| `Profile/delete_picture.php` | POST | Removes the picture. |

### Changed files

| File | Change |
|---|---|
| `Profile/profile.php` | Also returns `"hasPicture": true/false`. |
| `Home/home.php` | Also returns `"hasPicture": true/false`. |
| `Profile/delete_account.php` | Also deletes the user's picture file. |

### Error messages (400)

| Case | Message |
|---|---|
| No file sent | `Please choose a picture` |
| Bigger than 2 MB | `The picture is too big (max 2 MB)` |
| Not a real JPG / PNG / GIF / WEBP | `The picture must be JPG, PNG, GIF or WEBP` |
| Upload failed | `The picture could not be uploaded, please try again` |

## 4. Frontend

| File | Change |
|---|---|
| `main.js` | New shared function `showAccountPicture(name, hasPicture)`: shows the picture from `picture.php`, or the first letter of the name in capital ("FT" if there is no name). If the picture fails to load, the letter stays. |
| `global.css` | `#account-picture` cuts the picture to the circle (`overflow: hidden`), and `#account-picture img` fills it (`object-fit: cover`). |
| `home.html` | The circle has an `<img id="account-picture-img">` and `<span id="account-letter">`. |
| `home.js` | Calls `showAccountPicture()` in `renderInfo()`. |
| `profile.html` | Same circle, plus a hidden file input, the **Change** / **Remove** buttons, and a message line (`.picture-box`). |
| `profile.css` | Styles for `.picture-box`, `.picture-buttons`, and `#picture-message`. |
| `profile.js` | New `UPLOAD_PICTURE_API` and `DELETE_PICTURE_API`. Checks the type and size before sending, uploads with `sendToBackend()`, and shows / hides the **Remove** button. |

## 5. Other

| File | Change |
|---|---|
| `.gitignore` | Added `src/Backend/uploads/`. |

## 6. Tested

With the PHP server and a fake logged-in session (MySQL was not running):

- Not logged in → `401`. No picture → `404`.
- A PHP file renamed to `.png` → refused. A 3 MB file → refused.
- A real PNG → saved, and `picture.php` sends back the same file.
- Remove → the file is deleted, and `picture.php` gives `404` again.
- In the browser: the picture shows in the circle with the **Change** and **Remove** buttons. After Remove, the letter **R** shows (for the name "reda") and the **Remove** button hides.

Not tested yet (they need MySQL): the name coming from the database, the **Home** page, and deleting the account.
