<?php
declare(strict_types=1);

// Check multipart fields, including nested galleries, before admin handlers run.
function validate_admin_files($names, $paths, $errors): bool
{
    if (is_array($names)) {
        foreach ($names as $i => $name) {
            if (!validate_admin_files($name, $paths[$i] ?? null, $errors[$i] ?? null)) return false;
        }
        return true;
    }
    if ($errors === UPLOAD_ERR_NO_FILE) return true;
    if ($errors !== UPLOAD_ERR_OK || !is_string($paths) || !is_uploaded_file($paths)) return false;
    if (preg_match('/[\x00-\x1f]|^\.|\.(?:php\w*|phar|phtml|shtml|cgi|exe|sh|js|html?)(?:\.|$)/i', $names)) return false;
    $ext = strtolower(pathinfo($names, PATHINFO_EXTENSION));
    $size = filesize($paths);
    if (!$size || $size > 20 * 1024 * 1024) return false;
    $types = ['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($paths);
    if (isset($types[$ext])) {
        if ($mime !== $types[$ext] || $size > 10 * 1024 * 1024) return false;
        $info = @getimagesize($paths);
        if (!$info || $info['mime'] !== $mime || !$info[0] || !$info[1] || $info[0]*$info[1] > 40000000) return false;
    } elseif ($ext === 'pdf') {
        if ($mime !== 'application/pdf' || file_get_contents($paths,false,null,0,5) !== '%PDF-') return false;
    } elseif (in_array($ext,['docx','xlsx'],true)) {
        if (!class_exists('ZipArchive')) return false;
        $zip = new ZipArchive();
        if ($zip->open($paths) !== true) return false;
        $total = 0;
        if ($zip->numFiles > 3000 || $zip->locateName($ext==='docx'?'word/document.xml':'xl/workbook.xml')===false) return false;
        for ($i=0;$i<$zip->numFiles;$i++) {
            $item = $zip->statIndex($i);
            if (!$item || ($total += $item['size']) > 67108864 ||
                preg_match('~(^/|\.\./|vbaProject|\.(php\w*|exe|phtml)$)~i',str_replace('\\','/',$item['name']))) return false;
        }
        $zip->close();
        return true;
    } elseif ($ext === 'xls') {
        if (!in_array($mime,['application/vnd.ms-excel','application/x-ole-storage','application/CDFV2'],true)) return false;
    } elseif (!in_array($ext,['csv','txt'],true) || !in_array($mime,['text/plain','text/csv','application/csv'],true)) {
        return false;
    }
    return stripos(file_get_contents($paths), '<?php') === false;
}

foreach ($_FILES as $upload) {
    if (!validate_admin_files($upload['name'], $upload['tmp_name'], $upload['error'])) {
        http_response_code(415);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Upload rejected. Check file type, contents and size. Use JPG, PNG or WebP for images.');
    }
}
