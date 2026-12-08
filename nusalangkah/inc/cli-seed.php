<?php
/**
 * Perintah WP-CLI untuk mengisi konten demo.
 *
 *   wp nusalangkah seed --images=/path/ke/folder/gambar
 *
 * Aman dijalankan berulang: data dengan slug yang sama dilewati.
 *
 * @package NusaLangkah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Konten demo Nusa Langkah.
 */
class NL_Seed_Command {

	/**
	 * Folder gambar sumber.
	 *
	 * @var string
	 */
	private $dir = '';

	/**
	 * Cache ID lampiran per nama berkas.
	 *
	 * @var array<string,int>
	 */
	private $media = array();

	/**
	 * Mengisi paket, destinasi, testimoni, artikel, halaman, dan menu.
	 *
	 * ## OPTIONS
	 *
	 * [--images=<dir>]
	 * : Folder berisi gambar .jpg (hasil tools/generate_images.py).
	 *
	 * @param array $args       Argumen posisi.
	 * @param array $assoc_args Argumen bernama.
	 */
	public function seed( $args, $assoc_args ) {
		$this->dir = rtrim( (string) ( $assoc_args['images'] ?? '' ), '/\\' );

		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		$terms = $this->seed_terms();
		$this->seed_pakets( $terms );
		$this->seed_testimoni();
		$this->seed_posts();
		$pages = $this->seed_pages();
		$this->seed_menus( $pages, $terms );

		$hero = $this->image( 'hero-jogja' );
		if ( $hero ) {
			set_theme_mod( 'nl_hero_image_id', $hero );
		}

		update_option( 'blogdescription', 'Paket wisata Jogja, Jawa Tengah, Bromo, Bali & Lombok' );
		flush_rewrite_rules();
		WP_CLI::success( 'Konten demo selesai dibuat.' );
	}

	/**
	 * Mengimpor gambar ke Media Library (sekali saja per berkas).
	 *
	 * @param string $name Nama berkas tanpa ekstensi.
	 * @return int ID lampiran, 0 bila tidak ada.
	 */
	private function image( $name ) {
		if ( isset( $this->media[ $name ] ) ) {
			return $this->media[ $name ];
		}
		$existing = get_posts(
			array(
				'post_type'   => 'attachment',
				'name'        => 'nl-' . $name,
				'numberposts' => 1,
				'fields'      => 'ids',
			)
		);
		if ( $existing ) {
			$this->media[ $name ] = (int) $existing[0];
			return $this->media[ $name ];
		}
		$file = $this->dir . '/' . $name . '.jpg';
		if ( ! $this->dir || ! file_exists( $file ) ) {
			return 0;
		}
		$tmp = wp_tempnam( $name . '.jpg' );
		copy( $file, $tmp );
		$id = media_handle_sideload(
			array(
				'name'     => 'nl-' . $name . '.jpg',
				'tmp_name' => $tmp,
			),
			0,
			ucwords( str_replace( '-', ' ', $name ) ),
			array( 'post_name' => 'nl-' . $name )
		);
		if ( is_wp_error( $id ) ) {
			WP_CLI::warning( $name . ': ' . $id->get_error_message() );
			return 0;
		}
		update_post_meta( $id, '_wp_attachment_image_alt', 'Ilustrasi ' . ucwords( str_replace( '-', ' ', $name ) ) );
		$this->media[ $name ] = (int) $id;
		return $this->media[ $name ];
	}

	/**
	 * Destinasi.
	 *
	 * @return array<string,int> slug => term_id.
	 */
	private function seed_terms() {
		$list = array(
			'yogyakarta'  => array( 'Yogyakarta', 'Candi, pantai selatan, lava tour Merapi, dan suasana kota pelajar yang hangat.', 'borobudur' ),
			'jawa-tengah' => array( 'Jawa Tengah', 'Golden sunrise Dieng, Borobudur, dan desa wisata di kaki Menoreh.', 'dieng' ),
			'jawa-timur'  => array( 'Jawa Timur', 'Lautan pasir Bromo, api biru Ijen, dan sejuknya Malang–Batu.', 'bromo' ),
			'bali'        => array( 'Bali', 'Sawah berundak Ubud, tebing Nusa Penida, dan senja di pantai barat.', 'bali' ),
			'lombok'      => array( 'Lombok', 'Gili Trawangan, pantai pasir putih, dan laut sebening kaca.', 'lombok' ),
		);
		$ids  = array();
		foreach ( $list as $slug => $t ) {
			$term = term_exists( $slug, 'destinasi' );
			if ( ! $term ) {
				$term = wp_insert_term(
					$t[0],
					'destinasi',
					array(
						'slug'        => $slug,
						'description' => $t[1],
					)
				);
			}
			$ids[ $slug ] = (int) $term['term_id'];
			$img          = $this->image( $t[2] );
			if ( $img ) {
				update_term_meta( $ids[ $slug ], 'nl_image_id', $img );
			}
		}
		WP_CLI::log( 'Destinasi: ' . count( $ids ) );
		return $ids;
	}

	/**
	 * Paket wisata.
	 *
	 * @param array<string,int> $terms Destinasi.
	 */
	private function seed_pakets( $terms ) {
		$incl_std = "Transportasi AC selama tur\nTiket masuk objek wisata\nPemandu lokal berlisensi\nAir mineral & snack harian\nAsuransi perjalanan\nDokumentasi foto";
		$excl_std = "Tiket pesawat/kereta ke kota tujuan\nPengeluaran pribadi\nTip pemandu & sopir (sukarela)";

		$pakets = array(
			array(
				'slug'     => 'jogja-heritage-3h2m',
				'title'    => 'Jogja Heritage 3 Hari 2 Malam',
				'dest'     => 'yogyakarta',
				'img'      => 'prambanan',
				'excerpt'  => 'Sunrise Borobudur, senja di Prambanan, kuliner Malioboro, dan kampung batik dalam satu perjalanan santai.',
				'content'  => "Paket paling lengkap untuk mengenal Yogyakarta dalam tiga hari. Ritmenya santai sehingga cocok untuk keluarga dengan anak maupun orang tua.\n\nAnda akan menyaksikan matahari terbit dari bukit di sekitar Borobudur, belajar membatik langsung dengan perajin, lalu menutup hari di kompleks Candi Prambanan saat langit berwarna jingga. Malamnya, kami ajak mencicipi kuliner legendaris di sekitar Malioboro.",
				'harga'    => 1850000,
				'coret'    => 2100000,
				'durasi'   => '3 Hari 2 Malam',
				'jemput'   => 'Bandara YIA / Stasiun Tugu',
				'peserta'  => '2–20 orang',
				'rating'   => 4.9,
				'itin'     => "Tiba di Jogja & Malioboro | Penjemputan, check-in hotel bintang 3, makan malam gudeg, jalan santai di Malioboro.\nSunrise Borobudur & kampung batik | Berangkat 04.00 ke bukit Punthuk Setumbu, tur Candi Borobudur, workshop batik tulis di Giriloyo.\nPrambanan & oleh-oleh | Sore di Candi Prambanan, belanja bakpia, lalu antar ke bandara atau stasiun.",
				'unggul'   => true,
			),
			array(
				'slug'    => 'merapi-lava-tour',
				'title'   => 'Merapi Lava Tour & Gumuk Pasir',
				'dest'    => 'yogyakarta',
				'img'     => 'merapi',
				'excerpt' => 'Naik jeep menyusuri jalur lahar Merapi, mampir Museum Sisa Hartaku, lalu sandboarding di Gumuk Pasir Parangkusumo.',
				'content' => 'Petualangan satu hari yang memacu adrenalin. Jeep terbuka membawa Anda melewati sungai dan bekas jalur lahar dingin, dilanjutkan sandboarding di satu-satunya gurun pasir pantai di Asia Tenggara.',
				'harga'   => 450000,
				'durasi'  => '1 Hari',
				'jemput'  => 'Hotel area Kota Yogyakarta',
				'peserta' => '1–4 orang per jeep',
				'rating'  => 4.8,
				'itin'    => "Lava tour Merapi | Jeep short trip: Bunker Kaliadem, Batu Alien, Museum Sisa Hartaku, dan Kali Kuning.\nGumuk Pasir Parangkusumo | Sandboarding sore, foto di gumuk, lalu kembali ke hotel.",
				'unggul'  => true,
			),
			array(
				'slug'    => 'pantai-gunungkidul-2h1m',
				'title'   => 'Pantai Gunungkidul 2 Hari 1 Malam',
				'dest'    => 'yogyakarta',
				'img'     => 'gunungkidul',
				'excerpt' => 'Jelajah pantai pasir putih Gunungkidul: Pantai Timang, Jogan, dan menginap di glamping tepi tebing.',
				'content' => 'Untuk Anda yang ingin melihat sisi lain Jogja. Kami pilihkan pantai yang belum terlalu ramai, lengkap dengan glamping menghadap Samudra Hindia.',
				'harga'   => 950000,
				'durasi'  => '2 Hari 1 Malam',
				'jemput'  => 'Hotel area Kota Yogyakarta',
				'peserta' => '2–12 orang',
				'rating'  => 4.7,
				'itin'    => "Pantai Timang & Jogan | Gondola Timang (opsional), air terjun pantai Jogan, malam api unggun di glamping.\nSunrise & Pantai Pok Tunggal | Sarapan, berenang, makan siang seafood, kembali ke kota.",
			),
			array(
				'slug'    => 'dieng-golden-sunrise',
				'title'   => 'Dieng Golden Sunrise 2 Hari 1 Malam',
				'dest'    => 'jawa-tengah',
				'img'     => 'dieng',
				'excerpt' => 'Golden sunrise Bukit Sikunir, Telaga Warna, Kawah Sikidang, dan Candi Arjuna di Negeri di Atas Awan.',
				'content' => 'Dieng adalah dataran tinggi berudara sejuk di ketinggian 2.000 mdpl. Kami atur perjalanan dini hari agar Anda tiba di puncak Sikunir tepat sebelum matahari terbit.',
				'harga'   => 1250000,
				'coret'   => 1400000,
				'durasi'  => '2 Hari 1 Malam',
				'jemput'  => 'Yogyakarta / Semarang',
				'peserta' => '2–15 orang',
				'rating'  => 4.9,
				'itin'    => "Perjalanan ke Dieng | Berangkat pagi, Candi Arjuna, Kawah Sikidang, Telaga Warna, menginap di homestay.\nGolden sunrise Sikunir | Pendakian ringan 30 menit, sarapan mi ongklok, kembali ke kota asal.",
				'unggul'  => true,
			),
			array(
				'slug'    => 'borobudur-sunrise-cycling',
				'title'   => 'Borobudur Sunrise & Village Cycling',
				'dest'    => 'jawa-tengah',
				'img'     => 'borobudur',
				'excerpt' => 'Sunrise di Punthuk Setumbu lalu bersepeda melewati desa, sawah, dan perajin gerabah di sekitar Borobudur.',
				'content' => 'Paket setengah hari yang tenang: menikmati kabut pagi di atas Borobudur, lalu bersepeda santai ditemani pemandu warga desa.',
				'harga'   => 650000,
				'durasi'  => '1 Hari',
				'jemput'  => 'Hotel area Yogyakarta / Magelang',
				'peserta' => '2–10 orang',
				'rating'  => 4.8,
				'itin'    => "Sunrise Punthuk Setumbu | Berangkat 03.30, menunggu matahari terbit dengan latar Borobudur.\nVillage cycling | Bersepeda 12 km melewati sawah, sentra gerabah Klipoh, dan makan siang khas desa.",
			),
			array(
				'slug'    => 'bromo-ijen-3h2m',
				'title'   => 'Bromo Midnight & Kawah Ijen 3 Hari 2 Malam',
				'dest'    => 'jawa-timur',
				'img'     => 'bromo',
				'excerpt' => 'Sunrise Penanjakan, lautan pasir Bromo, lalu blue fire Kawah Ijen. Paket favorit pencinta gunung.',
				'content' => 'Perjalanan ikonik Jawa Timur yang dirancang efisien: jeep 4x4 Bromo saat dini hari, istirahat di Bondowoso, lalu pendakian malam ke Ijen untuk melihat api biru.',
				'harga'   => 2450000,
				'coret'   => 2750000,
				'durasi'  => '3 Hari 2 Malam',
				'jemput'  => 'Surabaya / Malang',
				'peserta' => '2–12 orang',
				'rating'  => 4.9,
				'itin'    => "Menuju Bromo | Jemput di Surabaya/Malang, check-in hotel di Cemoro Lawang, istirahat.\nSunrise Penanjakan & kawah Bromo | Jeep 4x4, lautan pasir, Pasir Berbisik, Bukit Teletubbies, lanjut ke Bondowoso.\nBlue fire Ijen | Pendakian 01.00, api biru, sunrise di bibir kawah, antar ke Banyuwangi.",
				'unggul'  => true,
			),
			array(
				'slug'    => 'malang-batu-keluarga',
				'title'   => 'Malang–Batu Family Trip 3 Hari 2 Malam',
				'dest'    => 'jawa-timur',
				'img'     => 'malang',
				'excerpt' => 'Liburan keluarga yang sejuk: Jatim Park, petik apel, Kampung Warna-Warni, dan Museum Angkut.',
				'content' => 'Paket ramah anak dengan jadwal yang tidak terburu-buru. Hotel dipilih dekat area wisata supaya waktu di jalan lebih sedikit.',
				'harga'   => 1750000,
				'durasi'  => '3 Hari 2 Malam',
				'jemput'  => 'Bandara Abdulrachman Saleh / Stasiun Malang',
				'peserta' => '2–30 orang',
				'rating'  => 4.7,
				'itin'    => "Kota Malang | Kampung Warna-Warni Jodipan, kuliner bakso Malang, check-in hotel di Batu.\nJatim Park & petik apel | Jatim Park 2, petik apel, malam di Alun-Alun Batu.\nMuseum Angkut & pulang | Museum Angkut, oleh-oleh keripik buah, antar ke bandara/stasiun.",
			),
			array(
				'slug'    => 'bali-ubud-nusa-penida',
				'title'   => 'Bali Ubud & Nusa Penida 4 Hari 3 Malam',
				'dest'    => 'bali',
				'img'     => 'ubud',
				'excerpt' => 'Sawah Tegallalang, Monkey Forest Ubud, snorkeling, dan tebing Kelingking di Nusa Penida.',
				'content' => 'Perpaduan budaya dan alam Bali. Dua malam di Ubud yang tenang, satu hari penuh menyeberang ke Nusa Penida, dan senja di Uluwatu.',
				'harga'   => 3250000,
				'coret'   => 3600000,
				'durasi'  => '4 Hari 3 Malam',
				'jemput'  => 'Bandara I Gusti Ngurah Rai',
				'peserta' => '2–15 orang',
				'rating'  => 4.9,
				'itin'    => "Tiba di Bali & Ubud | Jemput bandara, Monkey Forest, Pasar Seni Ubud.\nTegallalang & Tirta Empul | Sawah berundak, ayunan, pura Tirta Empul, makan bebek garing.\nNusa Penida | Fast boat, Kelingking Beach, Broken Beach, snorkeling Crystal Bay.\nUluwatu & pulang | Pantai Padang Padang, pura Uluwatu, antar ke bandara.",
				'unggul'  => true,
			),
			array(
				'slug'    => 'lombok-gili-trawangan',
				'title'   => 'Lombok & Gili Trawangan 3 Hari 2 Malam',
				'dest'    => 'lombok',
				'img'     => 'lombok',
				'excerpt' => 'Snorkeling bersama penyu di tiga Gili, pantai Kuta Mandalika, dan desa adat Sade.',
				'content' => 'Laut jernih, pasir putih, dan budaya Sasak. Paket ini cocok untuk honeymoon maupun liburan bersama teman.',
				'harga'   => 2950000,
				'durasi'  => '3 Hari 2 Malam',
				'jemput'  => 'Bandara Lombok (LOP)',
				'peserta' => '2–10 orang',
				'rating'  => 4.8,
				'itin'    => "Lombok Selatan | Desa Sade, Pantai Tanjung Aan, Bukit Merese saat senja.\nTiga Gili | Snorkeling Gili Trawangan, Meno, Air; sepeda keliling Gili.\nKembali | Belanja mutiara, antar ke bandara.",
				'unggul'  => true,
			),
		);

		$n = 0;
		foreach ( $pakets as $p ) {
			if ( get_page_by_path( $p['slug'], OBJECT, 'paket' ) ) {
				continue;
			}
			$id = wp_insert_post(
				array(
					'post_type'    => 'paket',
					'post_status'  => 'publish',
					'post_name'    => $p['slug'],
					'post_title'   => $p['title'],
					'post_excerpt' => $p['excerpt'],
					'post_content' => wpautop( $p['content'] ),
					'post_date'    => wp_date( 'Y-m-d H:i:s', time() - $n * HOUR_IN_SECONDS ),
				)
			);
			wp_set_object_terms( $id, $terms[ $p['dest'] ], 'destinasi' );
			$meta = array(
				'_nl_harga'          => $p['harga'],
				'_nl_harga_coret'    => $p['coret'] ?? 0,
				'_nl_durasi'         => $p['durasi'],
				'_nl_titik_jemput'   => $p['jemput'],
				'_nl_peserta'        => $p['peserta'],
				'_nl_rating'         => $p['rating'],
				'_nl_itinerary'      => $p['itin'],
				'_nl_termasuk'       => $incl_std . ( str_contains( $p['durasi'], 'Malam' ) ? "\nHotel/homestay sesuai paket" : '' ),
				'_nl_tidak_termasuk' => $excl_std,
				'_nl_unggulan'       => empty( $p['unggul'] ) ? '' : '1',
			);
			foreach ( $meta as $k => $v ) {
				update_post_meta( $id, $k, $v );
			}
			$img = $this->image( $p['img'] );
			if ( $img ) {
				set_post_thumbnail( $id, $img );
			}
			++$n;
		}
		WP_CLI::log( 'Paket baru: ' . $n );
	}

	/**
	 * Testimoni.
	 */
	private function seed_testimoni() {
		if ( wp_count_posts( 'testimoni' )->publish ) {
			return;
		}
		$list = array(
			array( 'Dewi Lestari', 'Bandung', 'Jogja Heritage', 'Itinerary-nya pas banget buat bawa orang tua. Pemandu sabar, mobil bersih, dan semua jadwal tepat waktu. Tahun depan mau ikut lagi ke Bromo.' ),
			array( 'Andi Pratama', 'Jakarta', 'Bromo & Ijen', 'Blue fire Ijen beneran pengalaman sekali seumur hidup. Tim Nusa Langkah sigap banget, sampai bawain masker gas dan jaket tambahan.' ),
			array( 'SMP Harapan Bangsa', 'Semarang', 'Study tour Jogja', 'Kami membawa 120 siswa dan semuanya terkoordinasi rapi. Laporan dan dokumentasi dikirim sehari setelah acara. Sangat direkomendasikan untuk sekolah.' ),
		);
		foreach ( $list as $t ) {
			$id = wp_insert_post(
				array(
					'post_type'    => 'testimoni',
					'post_status'  => 'publish',
					'post_title'   => $t[0],
					'post_content' => $t[3],
				)
			);
			update_post_meta( $id, '_nl_asal', $t[1] );
			update_post_meta( $id, '_nl_paket_diikuti', $t[2] );
		}
		WP_CLI::log( 'Testimoni: 3' );
	}

	/**
	 * Artikel blog.
	 */
	private function seed_posts() {
		$cat = term_exists( 'tips-perjalanan', 'category' );
		if ( ! $cat ) {
			$cat = wp_insert_term( 'Tips Perjalanan', 'category', array( 'slug' => 'tips-perjalanan' ) );
		}
		$cat2 = term_exists( 'panduan-destinasi', 'category' );
		if ( ! $cat2 ) {
			$cat2 = wp_insert_term( 'Panduan Destinasi', 'category', array( 'slug' => 'panduan-destinasi' ) );
		}

		$posts = array(
			array(
				'slug'  => 'tips-sunrise-borobudur',
				'title' => '7 Tips Berburu Sunrise Borobudur agar Tidak Kecewa',
				'img'   => 'borobudur',
				'cat'   => $cat2['term_id'],
				'body'  => "<p>Sunrise Borobudur adalah salah satu momen paling dicari di Jawa Tengah. Agar perjalanan dini hari Anda terbayar, perhatikan beberapa hal berikut.</p>\n<h2>1. Pilih bulan kemarau</h2><p>Mei sampai September biasanya memberi peluang langit cerah paling besar.</p>\n<h2>2. Berangkat sebelum pukul 04.00</h2><p>Jalur menuju Punthuk Setumbu cukup ramai menjelang subuh. Datang lebih awal agar dapat posisi terbaik.</p>\n<h2>3. Bawa jaket tipis</h2><p>Udara pagi di perbukitan Menoreh bisa mencapai 18°C.</p>\n<blockquote>Kabut tipis justru membuat Borobudur terlihat seperti mengapung. Jangan buru-buru pulang jika matahari tertutup awan.</blockquote>\n<h2>4. Siapkan lensa tele</h2><p>Jarak bukit ke candi sekitar 4 km, jadi zoom 2–3x akan sangat membantu.</p>",
			),
			array(
				'slug'  => 'checklist-barang-bawaan-bromo',
				'title' => 'Checklist Barang Bawaan ke Bromo dan Ijen',
				'img'   => 'bromo',
				'cat'   => $cat['term_id'],
				'body'  => "<p>Suhu di Penanjakan bisa turun hingga 5°C, sementara jalur Ijen menuntut fisik yang prima. Berikut daftar yang wajib masuk tas Anda.</p>\n<ul><li>Jaket tebal, sarung tangan, dan kupluk</li><li>Sepatu dengan sol bergerigi</li><li>Masker gas (biasanya disediakan operator)</li><li>Senter kepala</li><li>Obat pribadi dan minyak angin</li></ul>\n<h2>Tips fisik</h2><p>Biasakan jalan kaki 30 menit setiap hari seminggu sebelum berangkat. Pendakian Ijen berjarak sekitar 3 km dengan tanjakan cukup curam.</p>",
			),
			array(
				'slug'  => 'study-tour-hemat',
				'title' => 'Cara Menyusun Study Tour Sekolah yang Hemat dan Aman',
				'img'   => 'malioboro',
				'cat'   => $cat['term_id'],
				'body'  => "<p>Study tour adalah pengalaman berharga bagi siswa, tetapi persiapannya sering membuat panitia sekolah kewalahan. Berikut langkah yang kami terapkan setiap menangani rombongan sekolah.</p>\n<h2>Tentukan tujuan belajar</h2><p>Mulai dari materi pelajaran: sejarah di Prambanan, geografi di Merapi, atau kewirausahaan di sentra batik.</p>\n<h2>Hitung rasio pendamping</h2><p>Idealnya 1 guru untuk 15 siswa, ditambah 1 pemandu per bus.</p>\n<h2>Pastikan armada laik jalan</h2><p>Minta salinan uji KIR dan pastikan sopir beristirahat cukup sebelum perjalanan malam.</p>",
			),
		);
		foreach ( $posts as $i => $p ) {
			if ( get_page_by_path( $p['slug'], OBJECT, 'post' ) ) {
				continue;
			}
			$id  = wp_insert_post(
				array(
					'post_status'   => 'publish',
					'post_name'     => $p['slug'],
					'post_title'    => $p['title'],
					'post_content'  => $p['body'],
					'post_category' => array( (int) $p['cat'] ),
					'post_date'     => wp_date( 'Y-m-d H:i:s', time() - ( $i + 1 ) * 3 * DAY_IN_SECONDS ),
				)
			);
			$img = $this->image( $p['img'] );
			if ( $img ) {
				set_post_thumbnail( $id, $img );
			}
		}
		// Artikel bawaan WordPress tidak diperlukan.
		$hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
		if ( ! $hello ) {
			$hello = get_page_by_path( 'halo-dunia', OBJECT, 'post' );
		}
		if ( $hello ) {
			wp_trash_post( $hello->ID );
		}
	}

	/**
	 * Halaman statis & pengaturan beranda.
	 *
	 * @return array<string,int>
	 */
	private function seed_pages() {
		$pages = array(
			'beranda' => array( 'Beranda', '', '' ),
			'jurnal'  => array( 'Jurnal', '', '' ),
			'tentang' => array(
				'Tentang Kami',
				'Berawal dari pemandu lokal Jogja, kini melayani perjalanan keluarga, kantor, dan sekolah ke berbagai penjuru Indonesia.',
				"<p>Nusa Langkah lahir dari keyakinan sederhana: liburan terbaik adalah liburan yang tidak membuat repot. Kami mengurus transportasi, akomodasi, tiket, hingga pemandu, sehingga Anda cukup menikmati perjalanan.</p>\n<h2>Nilai yang kami pegang</h2>\n<ul><li><strong>Transparan.</strong> Semua biaya ditulis di depan.</li><li><strong>Lokal.</strong> Kami bekerja sama dengan warga, homestay, dan UMKM di setiap destinasi.</li><li><strong>Aman.</strong> Armada terawat dan setiap peserta diasuransikan.</li></ul>\n<h2>Tim kami</h2>\n<p>Didukung 25 pemandu bersertifikat dan tim operasional yang siaga 24 jam selama perjalanan berlangsung.</p>",
			),
			'kontak'  => array(
				'Kontak',
				'Ceritakan rencana perjalanan Anda. Penawaran dan itinerary kami kirim gratis dalam 1×24 jam.',
				'<p>Butuh jawaban cepat? Chat WhatsApp kami. Untuk rombongan sekolah atau kantor, isi form agar tim kami bisa menyiapkan penawaran yang lengkap.</p>',
			),
		);
		$ids   = array();
		foreach ( $pages as $slug => $p ) {
			$page = get_page_by_path( $slug );
			if ( $page ) {
				$ids[ $slug ] = $page->ID;
				continue;
			}
			$ids[ $slug ] = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_name'    => $slug,
					'post_title'   => $p[0],
					'post_excerpt' => $p[1],
					'post_content' => $p[2],
				)
			);
		}
		add_post_type_support( 'page', 'excerpt' );
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $ids['beranda'] );
		update_option( 'page_for_posts', $ids['jurnal'] );

		$sample = get_page_by_path( 'sample-page' );
		if ( ! $sample ) {
			$sample = get_page_by_path( 'contoh-halaman' );
		}
		if ( $sample ) {
			wp_trash_post( $sample->ID );
		}
		return $ids;
	}

	/**
	 * Menu utama & footer.
	 *
	 * @param array<string,int> $pages Halaman.
	 * @param array<string,int> $terms Destinasi.
	 */
	private function seed_menus( $pages, $terms ) {
		$locations = get_theme_mod( 'nav_menu_locations', array() );
		if ( ! empty( $locations['primary'] ) && wp_get_nav_menu_object( $locations['primary'] ) ) {
			return;
		}

		$main = wp_create_nav_menu( 'Menu Utama' );
		wp_update_nav_menu_item( $main, 0, array( 'menu-item-title' => 'Beranda', 'menu-item-object' => 'page', 'menu-item-object-id' => $pages['beranda'], 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
		$paket = wp_update_nav_menu_item( $main, 0, array( 'menu-item-title' => 'Paket Wisata', 'menu-item-object' => 'paket', 'menu-item-type' => 'post_type_archive', 'menu-item-status' => 'publish' ) );
		foreach ( $terms as $term_id ) {
			wp_update_nav_menu_item( $main, 0, array( 'menu-item-object' => 'destinasi', 'menu-item-object-id' => $term_id, 'menu-item-type' => 'taxonomy', 'menu-item-parent-id' => $paket, 'menu-item-status' => 'publish' ) );
		}
		foreach ( array( 'tentang', 'jurnal', 'kontak' ) as $slug ) {
			wp_update_nav_menu_item( $main, 0, array( 'menu-item-object' => 'page', 'menu-item-object-id' => $pages[ $slug ], 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
		}

		$foot = wp_create_nav_menu( 'Menu Footer' );
		foreach ( array( 'tentang', 'jurnal', 'kontak' ) as $slug ) {
			wp_update_nav_menu_item( $foot, 0, array( 'menu-item-object' => 'page', 'menu-item-object-id' => $pages[ $slug ], 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
		}
		wp_update_nav_menu_item( $foot, 0, array( 'menu-item-title' => 'Semua Paket', 'menu-item-object' => 'paket', 'menu-item-type' => 'post_type_archive', 'menu-item-status' => 'publish' ) );

		set_theme_mod(
			'nav_menu_locations',
			array(
				'primary' => $main,
				'footer'  => $foot,
			)
		);
	}
}

WP_CLI::add_command( 'nusalangkah', 'NL_Seed_Command' );
