"""
Verified Reference Constants for BPS Publication Audit Engine (100% Local).
Derived from Pedoman Pembuatan Publikasi BPS Edisi 2023 (Bab 4) and
reviewer standards across Gorontalo Province (7501-7571).
"""

GORONTALO_REGENCIES = {
    "7501": {
        "name": "Kabupaten Boalemo",
        "short_name": "Boalemo",
        "en_name": "Boalemo Regency",
        "signing_city": "Tilamuta",
        "url_hint": "boalemokab",
        "districts": [
            "Dulupi", "Tilamuta", "Mananggu", "Botumoito",
            "Paguyaman Pantai", "Paguyaman", "Wonosari",
        ],
    },
    "7502": {
        "name": "Kabupaten Gorontalo",
        "short_name": "Gorontalo",
        "en_name": "Gorontalo Regency",
        "signing_city": "Gorontalo",  # Standardized by Kab. Gorontalo reviewers (replacing Limboto)
        "url_hint": "gorontalokab",
        "districts": [
            "Asparaga", "Boliyohuto", "Tabongo", "Batudaa Pantai", "Tibawa",
            "Limboto", "Tilango", "Telaga", "Bongomeme", "Batudaa",
            "Biluhu", "Bilato", "Tolangohula", "Dungaliyo", "Limboto Barat",
            "Telaga Biru", "Talaga Jaya", "Telaga Jaya", "Mootilango", "Pulubala",
        ],
    },
    "7503": {
        "name": "Kabupaten Pohuwato",
        "short_name": "Pohuwato",
        "en_name": "Pohuwato Regency",
        "signing_city": "Marisa",
        "url_hint": "pohuwatokab",
        "districts": [
            "Marisa", "Paguat", "Dengilo", "Taluditi", "Popayato Barat",
            "Lemito", "Wanggarasi", "Popayato", "Popayato Timur",
            "Randangan", "Patilanggio", "Buntulia", "Duhiadaa",
        ],
    },
    "7504": {
        "name": "Kabupaten Bone Bolango",
        "short_name": "Bone Bolango",
        "en_name": "Bone Bolango Regency",
        "signing_city": "Suwawa",
        "url_hint": "bonebolangokab",
        "districts": [
            "Bulango Ulu", "Bone", "Kabila", "Tapa", "Suwawa",
            "Suwawa Tengah", "Tilongkabila", "Suwawa Selatan", "Bulawa",
            "Bone Raya", "Bulango Utara", "Bulango Selatan", "Bulango Timur",
            "Kabila Bone", "Botu Pingge", "Botupingge", "Bonepantai",
            "Suwawa Timur", "Pinogu",
        ],
    },
    "7505": {
        "name": "Kabupaten Gorontalo Utara",
        "short_name": "Gorontalo Utara",
        "en_name": "Gorontalo Utara Regency",
        "signing_city": "Kwandang",
        "url_hint": "gorontaloutarakab",
        "districts": [
            "Kwandang", "Sumalata Timur", "Tolinggula", "Biau", "Tomilito",
            "Gentuma Raya", "Atinggola", "Monano", "Sumalata",
            "Ponelo Kepulauan", "Anggrek",
        ],
    },
    "7571": {
        "name": "Kota Gorontalo",
        "short_name": "Kota Gorontalo",
        "en_name": "Gorontalo Municipality",
        "signing_city": "Gorontalo",
        "url_hint": "gorontalokota",
        "districts": [
            "Kota Tengah", "Dumbo Raya", "Kota Barat", "Dungingi",
            "Kota Selatan", "Kota Timur", "Hulonthalangi",
            "Kota Utara", "Sipatana",
        ],
    },
}

ALL_GORONTALO_DISTRICTS = {
    d.lower(): (code, d)
    for code, info in GORONTALO_REGENCIES.items()
    for d in info["districts"]
}

# Mapping agency keywords found in body table "Sumber/Source:" lines to
# human-readable names and matching tokens expected on Kontributor Data page.
SOURCE_AGENCY_KEYWORDS = [
    (
        "Badan Informasi Geospasial (BIG)",
        ["badan informasi geospasial", "geospatial information agency"],
        ["geospasial", "big"],
    ),
    (
        "Kementerian Pendidikan Dasar dan Menengah",
        ["kementerian pendidikan dasar dan menengah", "kemendikdasmen", "primary and secondary education"],
        ["pendidikan dasar", "kemendikdasmen", "pendidikan"],
    ),
    (
        "Kementerian Agama",
        ["kementerian agama", "kementrian agama", "ministry of religious affairs"],
        ["agama", "kemenag"],
    ),
    (
        "Kementerian Pertanian / Ministry of Agriculture",
        ["kementerian pertanian", "ministry of agriculture"],
        ["pertanian"],
    ),
    (
        "PT PLN (Persero)",
        ["pt pln", "perusahaan listrik negara", "pln ("],
        ["pln"],
    ),
    (
        "Dinas Kesehatan / Puskesmas",
        ["dinas kesehatan", "puskesmas", "public health center", "health office"],
        ["kesehatan", "puskesmas"],
    ),
    (
        "Dinas Kependudukan dan Pencatatan Sipil",
        ["dinas kependudukan dan pencatatan sipil", "dukcapil", "population and civil registration"],
        ["kependudukan", "dukcapil", "pencatatan sipil"],
    ),
    (
        "Dinas Sosial",
        ["dinas sosial", "social service", "social affairs"],
        ["sosial"],
    ),
    (
        "Dinas Pariwisata",
        ["dinas pariwisata", "tourism office"],
        ["pariwisata"],
    ),
    (
        "Kementerian Komunikasi dan Digital / PT Pos",
        ["pt pos", "komunikasi dan informatika", "kementerian komunikasi"],
        ["komunikasi", "pos indonesia", "diskominfo"],
    ),
    (
        "Badan Pusat Statistik (BPS)",
        ["badan pusat statistik", "bps-statistics"],
        ["statistik", "bps"],
    ),
]

# Calibrated typo & non-standard phrasing lexicon from Pedoman BPS 2023 + 77 Gorontalo reports
CORPUS_TYPO_LEXICON = [
    (r'\bAccomodation\b', "Accomodation", "Accommodation", "salah ketik (kurang huruf 'm')"),
    (r'\bSubdistric\b(?![ts])', "Subdistric", "Subdistrict", "kurang huruf 't'"),
    (r'\bSudistricts?\b', "Sudistricts", "Subdistricts", "kurang huruf 'b'"),
    (r'\b[Ss]ub\s+districts?\b', "Sub districts", "Subdistricts", "dipisah spasi"),
    (r'\bGoverment\b', "Goverment", "Government", "kurang huruf 'n'"),
    (r'\bNighbourhood\b', "Nighbourhood", "Neighbourhood", "kurang huruf 'e'"),
    (r'\bPersentage\b', "Persentage", "Percentage", "tertulis huruf 's'"),
    (r'\bPresentase\b', "Presentase", "Persentase", "ejaan tidak baku"),
    (r'\bWomwn\b', "Womwn", "Women", "salah ketik"),
    (r'\bKecamata\b(?![n])', "Kecamata", "Kecamatan", "kurang huruf 'n'"),
    (r'\bKelularah\b', "Kelularah", "Kelurahan", "salah ketik"),
    (r'\bMobile Portal Service\b', "Mobile Portal Service", "Mobile Postal Service", "tertulis 'Portal' bukan 'Postal'"),
    (r'\bInsonesia\b', "Insonesia", "Indonesia", "salah ketik"),
    (r'\bStattistics\b', "Stattistics", "Statistics", "kelebihan huruf 't'"),
    (r'\bMuncipality\b', "Muncipality", "Municipality", "kurang huruf 'i'"),
    (r'\bMunicipitality\b', "Municipitality", "Municipality", "kelebihan suku kata 'pi'"),
    (r'\bMeterologi\b', "Meterologi", "Meteorologi", "kurang huruf 'o'"),
    (r'\bWhole-seller\b', "Whole-seller", "Wholesaler", "istilah nonbaku"),
    (r'\bPrimary Schoool\b', "Primary Schoool", "Primary School", "kelebihan huruf 'o'"),
    (r'\bShopping complexs\b', "Shopping complexs", "Shopping complexes", "akhiran jamak tidak baku"),
    (r'\bRestourant\b', "Restourant", "Restaurant", "salah ketik"),
    (r'\bAnual\b', "Anual", "Annual", "kurang huruf 'n'"),
    (r'\bKindegarten\b', "Kindegarten", "Kindergarten", "kurang huruf 'r'"),
    (r'\bPostoffice\b', "Postoffice", "Post office", "ditulis serangkai"),
    (r'\bAgricultural Statistik\b', "Agricultural Statistik", "Agricultural Statistics", "campuran kata Indonesia"),
    (r'\bgenap semester\b', "genap semester", "even semester", "terjemahan belum lengkap"),
    (r'\babou\b', "abou", "about", "kurang huruf 't'"),
    (r'\bvilages\b', "vilages", "villages", "kurang huruf 'l'"),
    (r'\bthe mos largest\b', "the mos largest", "the largest", "kesalahan gramatika Inggris"),
    (r'\bEnvironment\s+s\b', "Environment s", "Environments", "huruf 's' terpisah spasi"),
    (r'\bmalesfor\b', "malesfor", "males for", "hilang spasi"),
    (r'\baspecified\b', "aspecified", "a specified", "hilang spasi"),
    (r'\bPermukimanKabupaten\b', "PermukimanKabupaten", "Permukiman Kabupaten", "dua kata menyatu tanpa spasi"),
    (r'\bGovernmentAdministrative\b', "GovernmentAdministrative", "Government Administrative", "dua kata menyatu tanpa spasi"),
    (r'\bbentukbentuk\b', "bentukbentuk", "bentuk-bentuk", "kata ulang tanpa tanda hubung"),
    (r'\blainlain\b', "lainlain", "lain-lain", "kata ulang tanpa tanda hubung"),
    (r'\bUndangUndang\b', "UndangUndang", "Undang-Undang", "kata ulang tanpa tanda hubung"),
    (r'\bdibawah\b', "dibawah", "di bawah", "kata depan ditulis serangkai"),
    (r'\bdiatas\b', "diatas", "di atas", "kata depan ditulis serangkai"),
    (r'\bDesa\s+desa\b', "Desa desa", "Desa", "pengulangan kata"),
    (r'\bOrchid Potted Orchid\b', "Orchid Potted Orchid", "Potted Orchid", "frasa ganda"),
    (r'\bType of Trade Facilities\s+Type of Trade Facilities\b', "Type of Trade Facilities (duplikat)", "Type of Trade Facilities", "frasa tertulis ganda"),
    (r'\bAktifitas\b', "Aktifitas", "Aktivitas", "bentuk tidak baku EYD V"),
    (r'\bIjin\b', "Ijin", "Izin", "bentuk tidak baku KBBI"),
    (r'\bNopember\b', "Nopember", "November", "bentuk tidak baku KBBI"),
    (r'\bPebruari\b', "Pebruari", "Februari", "bentuk tidak baku KBBI"),
    (r'\bPropinsi\b', "Propinsi", "Provinsi", "bentuk tidak baku KBBI"),
    (r'\bApotik\b', "Apotik", "Apotek", "bentuk tidak baku KBBI"),
    (r'\b202\s+[0-9]\b', "202 X (terpisah spasi)", "__DYNAMIC_YEAR__", "angka tahun terpecah spasi"),
]

DISCRETE_COLUMN_KEYWORDS = [
    "jumlah desa", "banyaknya desa", "jumlah kelurahan", "jumlah sekolah",
    "banyaknya sekolah", "jumlah guru", "banyaknya guru", "jumlah murid",
    "fasilitas kesehatan", "puskesmas", "pustu", "rumah sakit", "apotek",
    "klinik", "tempat ibadah", "masjid", "mushola", "gereja", "pura", "vihara",
    "menara", "base transceiver", "koperasi", "bank", "pasar", "sarana perdagangan",
    "minimarket", "toko", "warung", "number of villages", "number of schools",
    "number of teachers", "number of pupils", "health facilities", "worship facilities",
    "religious facilities", "cooperatives", "banks", "markets",
]

NON_SUM_COLUMN_KEYWORDS = [
    "persen", "%", "rasio", "ratio", "kepadatan", "density", "indeks", "index",
    "rata-rata", "average", "mean", "median", "jarak", "distance", "tinggi",
    "elevation", "altitude", "suhu", "temperature", "tahun", "year", "kode", "code",
    "laju", "growth", "produktivitas", "productivity",
]
