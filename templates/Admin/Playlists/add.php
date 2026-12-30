<?php
$this->assign('title', 'Tambah Playlist');
echo $this->element('Admin/Playlists/_form', [
    'playlist' => $playlist,
    'dealers' => $dealers,
    'wilayahList' => $wilayahList,
    'kategoriList' => $kategoriList,
    'apiKey' => $apiKey,
]);
