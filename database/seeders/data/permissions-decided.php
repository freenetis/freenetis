<?php

declare(strict_types=1);

/*
 * Oprávnění, která stará verze nemá a nová potřebuje (kapitola 5.5, N5).
 *
 * Generovaný katalog vedle (`permissions.php`) je sjednocení toho, co stará
 * verze kontroluje v kódu a co je v produkci udělené — odvodit z něj jde
 * jen to, co tam je. Tohle jsou rozhodnutí o nové verzi, takže se píšou
 * ručně a převod je uděluje jako každé jiné.
 */

return [
    /*
     * Přístup k souboru se v nové verzi ptá Policy záznamu, ke kterému
     * soubor patří, a nad tím stojí tahle tři globální oprávnění. Stará
     * verze pro ně nemá `axo` vůbec: `Files_Controller` × `files` se
     * v kódu kontroluje (`controllers/files.php:325`), ale ani
     * `axo_doc.xml`, ani produkční `axo` takový řádek nemají, takže ta
     * kontrola dnes nikomu nic nepovolí a o přístupu k souborům rozhodují
     * jen `file_categories_permissions`. Ty se ruší a převádějí sem
     * (F2b.4).
     */
    'files.view',
    'files.edit',
    'files.delete',
];
