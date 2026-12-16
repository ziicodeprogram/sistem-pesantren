<?php

namespace backend\controllers;

use Yii;
use common\components\SecurityHelper;
use yii\helpers\Html;
use yii\helpers\HtmlPurifier;
use yii\web\Controller;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;

/**
 * Controller untuk mengelola seluruh aspek dan tampilan halaman frontend website
 */
class PengaturanFrontendController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function ($rule, $action) {
                            $user = Yii::$app->user->identity;
                            if (!$user) {
                                return false;
                            }
                            $role = strtolower($user->role ?? '');
                            return ($user->isSuperAdmin() || $user->isEditorWeb() || $role === 'admin' || $role == 1 || $role === '1' || $role === 'superadmin' || $role === 'editor_web');
                        }
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'simpan' => ['post'],
                    'simpan-berita' => ['post'],
                    'hapus-berita' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Optional connection to external WordPress MySQL database ONLY when configured via .env
     */
    private function getWpMysqlPdo(): ?\PDO
    {
        $dsn = trim((string)getenv('WP_DB_DSN'));
        if ($dsn === '') {
            return null;
        }
        $user = (string)getenv('WP_DB_USER');
        $pass = (string)getenv('WP_DB_PASS');
        return new \PDO($dsn, $user, $pass, [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
        ]);
    }

    private function getDefinitions()
    {
        $defFile = Yii::getAlias('@common/config/frontend_definitions.json');
        if (!file_exists($defFile)) {
            $defFile = dirname(Yii::getAlias('@backend')) . '/scratch_definitions.json';
        }
        if (file_exists($defFile)) {
            return json_decode(file_get_contents($defFile), true);
        }
        return [];
    }

    public function actionIndex($slug = 'pengaturan-landing-page')
    {
        $defs = $this->getDefinitions();
        if (!isset($defs[$slug])) {
            $slug = 'pengaturan-landing-page';
        }

        $db = Yii::$app->db;

        // Ambil post ID di PostgreSQL
        $post = $db->createCommand("
            SELECT id, post_title FROM wp_posts 
            WHERE post_name = :slug AND post_type = 'page' 
            ORDER BY id DESC LIMIT 1", [':slug' => $slug])->queryOne();

        $postId = $post['id'] ?? 0;

        // Ambil seluruh meta saat ini
        $currentValues = [];
        if ($postId) {
            $rows = $db->createCommand("
                SELECT meta_key, meta_value FROM wp_postmeta 
                WHERE post_id = :pid", [':pid' => $postId])->queryAll();
            foreach ($rows as $r) {
                $currentValues[$r['meta_key']] = $r['meta_value'];
            }
        }

        // Tentukan link preview frontend tanpa bergantung pada Host header yang tidak tervalidasi
        $frontendBase = SecurityHelper::getFrontendBaseUrl();
        $frontendUrl = $frontendBase . '/index.php';
        if ($slug === 'pengaturan-kontak') {
            $frontendUrl .= '?r=site/contact';
        } elseif ($slug === 'pengaturan-profil') {
            $frontendUrl .= '?r=site/profil';
        } elseif ($slug === 'pengaturan-pendidikan') {
            $frontendUrl .= '?r=site/pendidikan';
        } elseif ($slug === 'pengaturan-pesantren') {
            $frontendUrl .= '?r=site/pesantren';
        } elseif ($slug === 'pengaturan-biaya') {
            $frontendUrl .= '?r=site/biaya';
        } elseif ($slug === 'pengaturan-galeri') {
            $frontendUrl .= '?r=site/galeri';
        } elseif ($slug === 'pengaturan-ppdb') {
            $frontendUrl .= '?r=site/ppdb';
        } elseif ($slug === 'pengaturan-berita') {
            $frontendUrl .= '?r=site/semua-berita';
        }

        $wpAdminBase = rtrim((string)(getenv('WP_ADMIN_BASE_URL') ?: '/wp-pesantren/wp-admin'), '/');
        $wpAdminUrl = $wpAdminBase . '/admin.php?page=' . urlencode($slug);

        $postsList = [];
        if ($slug === 'pengaturan-berita') {
            try {
                $rawPosts = $db->createCommand("
                    SELECT p.id, p.post_title, p.post_name, p.post_date, p.post_excerpt, p.post_content, u.display_name AS author_name 
                    FROM wp_posts p
                    LEFT JOIN wp_users u ON p.post_author = u.id
                    WHERE p.post_type = 'post' 
                    ORDER BY p.post_date DESC
                ")->queryAll();

                $postIds = [];
                foreach ($rawPosts as $rp) {
                    $rpId = (int)($rp['id'] ?? 0);
                    if ($rpId > 0) {
                        $postIds[] = $rpId;
                    }
                }
                $postIds = array_values(array_unique($postIds));

                $catMap = [];
                $metaMap = [];
                $thumbIds = [];
                $thumbGuidMap = [];

                if (!empty($postIds)) {
                    $catRows = (new \yii\db\Query())
                        ->select(['tr.object_id', 't.name'])
                        ->from(['tr' => 'wp_term_relationships'])
                        ->innerJoin(['tt' => 'wp_term_taxonomy'], 'tt.term_taxonomy_id = tr.term_taxonomy_id')
                        ->innerJoin(['t' => 'wp_terms'], 't.term_id = tt.term_id')
                        ->where(['tr.object_id' => $postIds, 'tt.taxonomy' => 'category'])
                        ->all($db);
                    foreach ($catRows as $cr) {
                        $oid = (int)$cr['object_id'];
                        if (!isset($catMap[$oid])) {
                            $catMap[$oid] = $cr['name'];
                        }
                    }

                    $metaRows = (new \yii\db\Query())
                        ->select(['post_id', 'meta_key', 'meta_value'])
                        ->from('wp_postmeta')
                        ->where([
                            'post_id' => $postIds,
                            'meta_key' => ['custom_image_url', '_thumbnail_id', 'penulis_nama'],
                        ])
                        ->all($db);
                    foreach ($metaRows as $mr) {
                        $pid = (int)$mr['post_id'];
                        $mk = (string)$mr['meta_key'];
                        if (!isset($metaMap[$pid][$mk])) {
                            $metaMap[$pid][$mk] = $mr['meta_value'];
                        }
                        if ($mk === '_thumbnail_id' && is_numeric($mr['meta_value']) && (int)$mr['meta_value'] > 0) {
                            $thumbIds[] = (int)$mr['meta_value'];
                        }
                    }

                    $thumbIds = array_values(array_unique($thumbIds));
                    if (!empty($thumbIds)) {
                        $attRows = (new \yii\db\Query())
                            ->select(['id', 'guid'])
                            ->from('wp_posts')
                            ->where(['id' => $thumbIds])
                            ->all($db);
                        foreach ($attRows as $ar) {
                            if (!empty($ar['guid'])) {
                                $thumbGuidMap[(int)$ar['id']] = $ar['guid'];
                            }
                        }
                    }
                }

                foreach ($rawPosts as $rp) {
                    $rpId = (int)$rp['id'];
                    $cat = $catMap[$rpId] ?? null;
                    $thumb = $metaMap[$rpId]['custom_image_url'] ?? '';
                    if (!$thumb) {
                        $thumbId = isset($metaMap[$rpId]['_thumbnail_id']) ? (int)$metaMap[$rpId]['_thumbnail_id'] : 0;
                        if ($thumbId > 0 && !empty($thumbGuidMap[$thumbId])) {
                            $thumb = $thumbGuidMap[$thumbId];
                        }
                    }
                    $author = $metaMap[$rpId]['penulis_nama'] ?? '';

                    $postsList[] = [
                        'id' => $rpId,
                        'title' => $rp['post_title'],
                        'slug' => $rp['post_name'],
                        'date' => $rp['post_date'],
                        'excerpt' => $rp['post_excerpt'],
                        'content' => $rp['post_content'],
                        'category' => $cat ?: 'Umum',
                        'author' => $author ?: ($rp['author_name'] ?: 'Humas Pesantren'),
                        'image' => $thumb ?: 'https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&q=80&w=600'
                    ];
                }
            } catch (\Exception $e) {
                $postsList = [];
            }
        }

        return $this->render('index', [
            'defs' => $defs,
            'currentSlug' => $slug,
            'pageData' => $defs[$slug],
            'currentValues' => $currentValues,
            'postId' => $postId,
            'frontendUrl' => $frontendUrl,
            'wpAdminUrl' => $wpAdminUrl,
            'postsList' => $postsList
        ]);
    }

    public function actionSimpan()
    {
        $slug = Yii::$app->request->post('slug', 'pengaturan-landing-page');
        $defs = $this->getDefinitions();

        if (!isset($defs[$slug])) {
            Yii::$app->session->setFlash('error', 'Halaman pengaturan tidak ditemukan.');
            return $this->redirect(['index']);
        }

        $db = Yii::$app->db;
        $post = $db->createCommand("
            SELECT id FROM wp_posts WHERE post_name = :slug AND post_type = 'page' 
            ORDER BY id DESC LIMIT 1", [':slug' => $slug])->queryOne();

        $postId = $post['id'] ?? null;
        if (!$postId) {
            $title = $defs[$slug]['title'];
            $now = date('Y-m-d H:i:s');
            $db->createCommand("
                INSERT INTO wp_posts (post_author, post_date, post_date_gmt, post_content, post_title, post_excerpt, post_status, comment_status, ping_status, post_password, post_name, to_ping, pinged, post_modified, post_modified_gmt, post_content_filtered, post_parent, guid, menu_order, post_type, post_mime_type, comment_count)
                VALUES (1, :now, :now, '', :title, '', 'publish', 'closed', 'closed', '', :slug, '', '', :now, :now, '', 0, '', 0, 'page', '', 0)", [
                    ':now' => $now,
                    ':title' => $title,
                    ':slug' => $slug
                ])->execute();
            $postId = $db->getLastInsertID('wp_posts_id_seq');
        }

        $postData = Yii::$app->request->post();
        $sections = $defs[$slug]['sections'] ?? [];
        $savedKeys = [];

        // Direktori upload frontend
        $uploadDir = dirname(Yii::getAlias('@backend')) . '/frontend/web/uploads/cms';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $allowedImageExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

        foreach ($sections as $sec) {
            foreach ($sec['fields'] as $fKey => $f) {
                $val = null;

                // Cek jika ada file gambar yang diunggah dari laptop (SVG dilarang untuk cegah Stored XSS)
                if (($f['type'] ?? '') === 'image') {
                    $uploadedFile = \yii\web\UploadedFile::getInstanceByName('file_' . $fKey);
                    if ($uploadedFile) {
                        $res = SecurityHelper::validateUpload($uploadedFile, $allowedImageExts, SecurityHelper::imageMimes(), 5 * 1024 * 1024);
                        if (!empty($res['valid'])) {
                            $ext = $res['ext'];
                            $safeKey = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$fKey) ?: 'img';
                            $fileName = SecurityHelper::generateSafeFileName($safeKey, $ext);
                            $targetPath = $uploadDir . '/' . $fileName;
                            if ($uploadedFile->saveAs($targetPath)) {
                                // Simpan path relatif agar portabel lintas domain/subpath dan bebas Host Header Poisoning
                                $val = 'uploads/cms/' . $fileName;
                            }
                        } else {
                            Yii::$app->session->setFlash('error', 'Upload gambar ' . Html::encode($fKey) . ' ditolak: ' . Html::encode($res['error'] ?? 'Format gambar tidak valid.'));
                        }
                    }
                }

                // Jika tidak ada upload file baru, gunakan nilai teks dari input
                if ($val === null && isset($postData[$fKey])) {
                    $rawInput = trim((string)$postData[$fKey]);
                    if (($f['type'] ?? '') === 'image' && $rawInput !== '') {
                        if (preg_match('#^(https?://|/|uploads/cms/)#i', $rawInput)) {
                            $val = $rawInput;
                        }
                    } else {
                        $rawStr = (string)$postData[$fKey];
                        $isUrlField = (bool)preg_match('/(url|link|maps|map|embed|youtube|whatsapp|instagram|facebook|tiktok)/i', (string)$fKey);
                        if ($isUrlField) {
                            $cleanUrl = strip_tags(trim($rawStr));
                            $val = preg_match('/^\s*(javascript|vbscript|data):/i', $cleanUrl) ? '' : $cleanUrl;
                        } elseif (stripos((string)$fKey, 'judul') !== false || stripos((string)$fKey, 'hero') !== false || strpos($rawStr, '<') !== false) {
                            $val = HtmlPurifier::process($rawStr, [
                                'HTML.Allowed' => 'span[class],br,strong,em,b,i',
                            ]);
                        } else {
                            $val = $rawStr;
                        }
                    }
                }

                if ($val !== null) {
                    // 1. Simpan ke PostgreSQL
                    $exist = $db->createCommand("SELECT meta_id FROM wp_postmeta WHERE post_id = :pid AND meta_key = :k", [
                        ':pid' => $postId,
                        ':k' => $fKey
                    ])->queryScalar();

                    if ($exist) {
                        $db->createCommand("UPDATE wp_postmeta SET meta_value = :v WHERE meta_id = :mid", [
                            ':v' => $val,
                            ':mid' => $exist
                        ])->execute();
                    } else {
                        $db->createCommand("INSERT INTO wp_postmeta (post_id, meta_key, meta_value) VALUES (:pid, :k, :v)", [
                            ':pid' => $postId,
                            ':k' => $fKey,
                            ':v' => $val
                        ])->execute();
                    }

                    $savedKeys[$fKey] = $val;
                }
            }
        }

        // 2. Sinkronkan ke MySQL WordPress (jika dikonfigurasi di .env)
        try {
            $myPdo = $this->getWpMysqlPdo();
            if ($myPdo) {
                $stmtPost = $myPdo->prepare("SELECT ID FROM wp_posts WHERE post_name = ? AND post_type = 'page' LIMIT 1");
                $stmtPost->execute([$slug]);
                $myPostId = $stmtPost->fetchColumn();

                if ($myPostId) {
                    foreach ($savedKeys as $k => $v) {
                        $check = $myPdo->prepare("SELECT meta_id FROM wp_postmeta WHERE post_id = ? AND meta_key = ?");
                        $check->execute([$myPostId, $k]);
                        $mId = $check->fetchColumn();
                        if ($mId) {
                            $myPdo->prepare("UPDATE wp_postmeta SET meta_value = ? WHERE meta_id = ?")->execute([$v, $mId]);
                        } else {
                            $myPdo->prepare("INSERT INTO wp_postmeta (post_id, meta_key, meta_value) VALUES (?, ?, ?)")->execute([$myPostId, $k, $v]);
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            Yii::warning("Sync to MySQL failed: " . $e->getMessage(), __METHOD__);
        }

        $safeTitle = Html::encode($defs[$slug]['title'] ?? $slug);
        Yii::$app->session->setFlash('success', "Pengaturan <b>{$safeTitle}</b> berhasil disimpan dan seketika aktif di halaman publik!");

        return $this->redirect(['index', 'slug' => $slug]);
    }

    public function actionSimpanBerita()
    {
        $request = Yii::$app->request;
        $id = (int)$request->post('id', 0);
        $title = trim((string)$request->post('post_title', ''));
        $kategori = trim((string)$request->post('post_category', 'Umum'));
        $author = trim((string)$request->post('post_author', 'Humas Pesantren'));
        $date = trim((string)$request->post('post_date', date('Y-m-d H:i:s')));
        $excerpt = trim((string)$request->post('post_excerpt', ''));
        $rawContent = trim((string)$request->post('post_content', ''));
        $content = HtmlPurifier::process($rawContent);
        $imageUrl = trim((string)$request->post('custom_image_url', ''));

        if ($imageUrl !== '' && !preg_match('#^(https?://|/|uploads/cms/)#i', $imageUrl)) {
            $imageUrl = '';
        }

        if (empty($title)) {
            Yii::$app->session->setFlash('error', 'Judul berita wajib diisi.');
            return $this->redirect(['index', 'slug' => 'pengaturan-berita']);
        }

        // Cek jika ada file gambar yang diunggah dari laptop
        $uploadDir = dirname(Yii::getAlias('@backend')) . '/frontend/web/uploads/cms';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }
        $uploadedFile = \yii\web\UploadedFile::getInstanceByName('gambar_berita');
        $allowedBeritaExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        if ($uploadedFile) {
            $res = SecurityHelper::validateUpload($uploadedFile, $allowedBeritaExts, SecurityHelper::imageMimes(), 5 * 1024 * 1024);
            if (!empty($res['valid'])) {
                $ext = $res['ext'];
                $fileName = SecurityHelper::generateSafeFileName('berita', $ext);
                if ($uploadedFile->saveAs($uploadDir . '/' . $fileName)) {
                    $imageUrl = 'uploads/cms/' . $fileName;
                }
            } else {
                Yii::$app->session->setFlash('error', 'Gambar berita ditolak: ' . Html::encode($res['error'] ?? 'Format gambar tidak valid.'));
                return $this->redirect(['index', 'slug' => 'pengaturan-berita']);
            }
        }

        $db = Yii::$app->db;

        // Buat slug
        $baseSlug = \yii\helpers\Inflector::slug($title);
        if (empty($baseSlug)) {
            $baseSlug = 'berita-' . time();
        }
        $slug = $baseSlug;

        // Pastikan sequence PostgreSQL aman
        try {
            $db->createCommand("SELECT setval('wp_posts_id_seq', COALESCE((SELECT MAX(id) FROM wp_posts), 1))")->execute();
        } catch (\Exception $e) {}

        $now = date('Y-m-d H:i:s');
        $postDate = !empty($date) ? date('Y-m-d H:i:s', strtotime($date)) : $now;
        $postExcerpt = strip_tags($excerpt) ?: mb_strimwidth(strip_tags($content), 0, 160, '...');

        if ($id <= 0) {
            // Cek keunikan slug untuk postingan baru
            $existSlug = $db->createCommand("SELECT id FROM wp_posts WHERE post_name = :s", [':s' => $slug])->queryScalar();
            if ($existSlug) {
                $slug = $baseSlug . '-' . time();
            }

            $db->createCommand()->insert('wp_posts', [
                'post_author' => 1,
                'post_date' => $postDate,
                'post_date_gmt' => gmdate('Y-m-d H:i:s', strtotime($postDate)),
                'post_content' => $content,
                'post_title' => $title,
                'post_excerpt' => $postExcerpt,
                'post_status' => 'publish',
                'comment_status' => 'closed',
                'ping_status' => 'closed',
                'post_name' => $slug,
                'post_modified' => $now,
                'post_modified_gmt' => gmdate('Y-m-d H:i:s', strtotime($now)),
                'post_parent' => 0,
                'post_type' => 'post',
                'to_ping' => '',
                'pinged' => '',
                'post_content_filtered' => ''
            ])->execute();

            $id = $db->getLastInsertID('wp_posts_id_seq');
            $msg = 'Berita baru "' . Html::encode($title) . '" berhasil diterbitkan!';
        } else {
            $db->createCommand()->update('wp_posts', [
                'post_title' => $title,
                'post_content' => $content,
                'post_excerpt' => $postExcerpt,
                'post_date' => $postDate,
                'post_date_gmt' => gmdate('Y-m-d H:i:s', strtotime($postDate)),
                'post_modified' => $now,
                'post_modified_gmt' => gmdate('Y-m-d H:i:s', strtotime($now)),
            ], 'id = :id', [':id' => $id])->execute();

            $msg = 'Berita "' . Html::encode($title) . '" berhasil diperbarui!';
        }

        // Simpan meta gambar & penulis
        if (!empty($imageUrl)) {
            $this->updateOrCreateMeta($id, 'custom_image_url', $imageUrl);
        }
        if (!empty($author)) {
            $this->updateOrCreateMeta($id, 'penulis_nama', $author);
        }

        // Update kategori (wp_terms, wp_term_taxonomy, wp_term_relationships)
        if (!empty($kategori)) {
            $this->assignCategory($id, $kategori);
        }

        // Sinkronisasi ke MySQL bila tersedia di .env
        try {
            $myPdo = $this->getWpMysqlPdo();
            if ($myPdo) {
                $exist = $myPdo->prepare("SELECT ID FROM wp_posts WHERE post_name = ?");
                $exist->execute([$slug]);
                $myId = $exist->fetchColumn();
                if (!$myId) {
                    $ins = $myPdo->prepare("INSERT INTO wp_posts (post_author, post_date, post_date_gmt, post_content, post_title, post_excerpt, post_status, comment_status, ping_status, post_name, post_modified, post_modified_gmt, post_parent, post_type, to_ping, pinged, post_content_filtered) VALUES (1, ?, ?, ?, ?, ?, 'publish', 'closed', 'closed', ?, ?, ?, 0, 'post', '', '', '')");
                    $ins->execute([$postDate, $postDate, $content, $title, $postExcerpt, $slug, $now, $now]);
                } else {
                    $upd = $myPdo->prepare("UPDATE wp_posts SET post_title = ?, post_content = ?, post_excerpt = ?, post_date = ?, post_modified = ? WHERE ID = ?");
                    $upd->execute([$title, $content, $postExcerpt, $postDate, $now, $myId]);
                }
            }
        } catch (\Exception $e) {}

        Yii::$app->session->setFlash('success', $msg);
        return $this->redirect(['index', 'slug' => 'pengaturan-berita']);
    }

    public function actionHapusBerita($id)
    {
        $id = (int)$id;
        $db = Yii::$app->db;
        $post = $db->createCommand("SELECT post_title, post_name FROM wp_posts WHERE id = :id AND post_type = 'post'", [':id' => $id])->queryOne();
        if ($post) {
            $db->createCommand("DELETE FROM wp_posts WHERE id = :id", [':id' => $id])->execute();
            $db->createCommand("DELETE FROM wp_postmeta WHERE post_id = :id", [':id' => $id])->execute();
            $db->createCommand("DELETE FROM wp_term_relationships WHERE object_id = :id", [':id' => $id])->execute();

            try {
                $myPdo = $this->getWpMysqlPdo();
                if ($myPdo) {
                    $myPdo->prepare("DELETE FROM wp_posts WHERE post_name = ? AND post_type = 'post'")->execute([$post['post_name']]);
                }
            } catch (\Exception $e) {}

            Yii::$app->session->setFlash('success', 'Berita "' . Html::encode($post['post_title']) . '" berhasil dihapus.');
        } else {
            Yii::$app->session->setFlash('error', 'Berita tidak ditemukan.');
        }
        return $this->redirect(['index', 'slug' => 'pengaturan-berita']);
    }

    private function updateOrCreateMeta($postId, $key, $value)
    {
        $db = Yii::$app->db;
        $exist = $db->createCommand("SELECT meta_id FROM wp_postmeta WHERE post_id = :pid AND meta_key = :k", [
            ':pid' => $postId,
            ':k' => $key
        ])->queryScalar();

        if ($exist) {
            $db->createCommand("UPDATE wp_postmeta SET meta_value = :v WHERE meta_id = :mid", [
                ':v' => $value,
                ':mid' => $exist
            ])->execute();
        } else {
            try {
                $db->createCommand("SELECT setval('wp_postmeta_meta_id_seq', COALESCE((SELECT MAX(meta_id) FROM wp_postmeta), 1))")->execute();
            } catch (\Exception $e) {}
            $db->createCommand("INSERT INTO wp_postmeta (post_id, meta_key, meta_value) VALUES (:pid, :k, :v)", [
                ':pid' => $postId,
                ':k' => $key,
                ':v' => $value
            ])->execute();
        }
    }

    private function assignCategory($postId, $categoryName)
    {
        $db = Yii::$app->db;
        $term = $db->createCommand("SELECT term_id FROM wp_terms WHERE name = :name LIMIT 1", [':name' => $categoryName])->queryOne();
        $termId = $term['term_id'] ?? null;
        if (!$termId) {
            $slug = \yii\helpers\Inflector::slug($categoryName);
            try {
                $db->createCommand("SELECT setval('wp_terms_term_id_seq', COALESCE((SELECT MAX(term_id) FROM wp_terms), 1))")->execute();
            } catch (\Exception $e) {}
            $db->createCommand("INSERT INTO wp_terms (name, slug, term_group) VALUES (:name, :slug, 0)", [
                ':name' => $categoryName,
                ':slug' => $slug
            ])->execute();
            $termId = $db->getLastInsertID('wp_terms_term_id_seq');

            try {
                $db->createCommand("SELECT setval('wp_term_taxonomy_term_taxonomy_id_seq', COALESCE((SELECT MAX(term_taxonomy_id) FROM wp_term_taxonomy), 1))")->execute();
            } catch (\Exception $e) {}
            $db->createCommand("INSERT INTO wp_term_taxonomy (term_id, taxonomy, description, parent, count) VALUES (:tid, 'category', '', 0, 1)", [
                ':tid' => $termId
            ])->execute();
            $ttId = $db->getLastInsertID('wp_term_taxonomy_term_taxonomy_id_seq');
        } else {
            $ttId = $db->createCommand("SELECT term_taxonomy_id FROM wp_term_taxonomy WHERE term_id = :tid AND taxonomy = 'category' LIMIT 1", [':tid' => $termId])->queryScalar();
            if (!$ttId) {
                try {
                    $db->createCommand("SELECT setval('wp_term_taxonomy_term_taxonomy_id_seq', COALESCE((SELECT MAX(term_taxonomy_id) FROM wp_term_taxonomy), 1))")->execute();
                } catch (\Exception $e) {}
                $db->createCommand("INSERT INTO wp_term_taxonomy (term_id, taxonomy, description, parent, count) VALUES (:tid, 'category', '', 0, 1)", [
                    ':tid' => $termId
                ])->execute();
                $ttId = $db->getLastInsertID('wp_term_taxonomy_term_taxonomy_id_seq');
            }
        }

        if ($ttId) {
            $db->createCommand("DELETE FROM wp_term_relationships WHERE object_id = :id", [':id' => $postId])->execute();
            $db->createCommand("INSERT INTO wp_term_relationships (object_id, term_taxonomy_id, term_order) VALUES (:id, :ttid, 0)", [
                ':id' => $postId,
                ':ttid' => $ttId
            ])->execute();
        }
    }
}
