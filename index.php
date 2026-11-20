<?php
// set page-specific title / description if needed
$pageTitle = 'InoSakti | Innovate Smartly - Engineering & Technology Solutions';
$pageDesc = 'InoSakti provides Applied Engineering & Technology Solutions, integrated smart systems, AI, IoT, and R&D.';
include __DIR__.'/inc/header.php';
?>
<section class="relative min-h-[90vh] flex items-center pt-20 overflow-hidden">
<div class="absolute inset-0 z-0">
<img alt="Engineering Workspace" class="w-full h-full object-cover" src="<?php echo $basePath; ?>/assets/img/background_utama.jpeg"/>
<div class="absolute inset-0 bg-white/40 dark:bg-black/60 backdrop-blur-[2px]"></div>
</div>
<div class="container mx-auto px-6 relative z-10">
<div class="max-w-2xl">
<h1 class="text-7xl lg:text-8xl font-black mb-2 tracking-tight">InoSakti</h1>
<h2 class="text-4xl lg:text-5xl font-bold mb-8 text-primary">Innovate <span class="text-slate-900 dark:text-white">Smartly</span></h2>
<p class="text-lg lg:text-xl text-slate-800 dark:text-slate-300 mb-10 leading-relaxed font-medium">
                    Applied Engineering &amp; Technology Solutions delivering engineering services, integrated smart systems, R&amp;D, software solutions, and education across AI, IoT, networking, RF, electronics, and renewable energy.
                </p>
<div class="flex flex-wrap gap-4">
<a class="px-8 py-4 bg-primary text-white rounded-lg font-bold hover:bg-blue-800 transition-colors" href="<?php echo $basePath; ?>/pages/company/about">
                        Kenali lebih lanjut →
                    </a>
<a class="px-8 py-4 bg-white text-slate-900 rounded-lg font-bold hover:bg-slate-50 transition-colors shadow-lg" href="https://wa.me/6285947146899">
                        Konsultasi Sekarang
                    </a>
</div>
</div>
</div>
</section>
<section class="py-24 bg-[#f8fafc] dark:bg-slate-900/50" id="layanan">
<div class="container mx-auto px-6">
<h2 class="section-title">Layanan Kami</h2>
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8 mb-16">
<div class="service-card group">
<div class="w-12 h-12 mb-6 text-primary"><span class="material-symbols-outlined text-4xl">developer_mode</span></div>
<h3 class="text-xl font-bold mb-4">Software Solutions</h3>
<p class="text-slate-600 dark:text-slate-400 text-sm mb-6 leading-relaxed">Pengembangan sistem perangkat lunak end-to-end, mencakup enterprise apps &amp; web systems berskala industri.</p>
<a class="text-primary font-bold text-sm flex items-center gap-1 group-hover:gap-2 transition-all" href="<?php echo $basePath; ?>/pages/services/software">Lihat lebih lanjut →</a>
</div>
<div class="service-card group">
<div class="w-12 h-12 mb-6 text-primary"><span class="material-symbols-outlined text-4xl">psychology</span></div>
<h3 class="text-xl font-bold mb-4">AI-Driven Systems</h3>
<p class="text-slate-600 dark:text-slate-400 text-sm mb-6 leading-relaxed">Solusi berbasis Artificial Intelligence untuk computer vision, predictive analytics, dan pengambilan keputusan cerdas.</p>
<a class="text-primary font-bold text-sm flex items-center gap-1 group-hover:gap-2 transition-all" href="<?php echo $basePath; ?>/pages/services/ai-driven">Lihat lebih lanjut →</a>
</div>
<div class="service-card group">
<div class="w-12 h-12 mb-6 text-primary"><span class="material-symbols-outlined text-4xl">memory</span></div>
<h3 class="text-xl font-bold mb-4">Embedded, IoT &amp; AIoT Engineering</h3>
<p class="text-slate-600 dark:text-slate-400 text-sm mb-6 leading-relaxed">Perancangan sistem embedded dan perangkat terhubung dengan implementasi edge intelligence untuk kontrol cerdas.</p>
<a class="text-primary font-bold text-sm flex items-center gap-1 group-hover:gap-2 transition-all" href="<?php echo $basePath; ?>/pages/services/aiot">Lihat lebih lanjut →</a>
</div>
<div class="service-card group">
<div class="w-12 h-12 mb-6 text-primary"><span class="material-symbols-outlined text-4xl">settings_input_antenna</span></div>
<h3 class="text-xl font-bold mb-4">Advanced Network &amp; RF Engineering</h3>
<p class="text-slate-600 dark:text-slate-400 text-sm mb-6 leading-relaxed">Perencanaan dan pengujian sistem jaringan serta rekayasa RF untuk kebutuhan komunikasi data infrastruktur tinggi.</p>
<a class="text-primary font-bold text-sm flex items-center gap-1 group-hover:gap-2 transition-all" href="<?php echo $basePath; ?>/pages/services/rf-engineering">Lihat lebih lanjut →</a>
</div>
<div class="service-card group">
<div class="w-12 h-12 mb-6 text-primary"><span class="material-symbols-outlined text-4xl">developer_board</span></div>
<h3 class="text-xl font-bold mb-4">Electronics &amp; Hardware Engineering</h3>
<p class="text-slate-600 dark:text-slate-400 text-sm mb-6 leading-relaxed">Desain sistem elektronik, PCB development, prototyping, dan fabrikasi perangkat teknologi standar industri.</p>
<a class="text-primary font-bold text-sm flex items-center gap-1 group-hover:gap-2 transition-all" href="<?php echo $basePath; ?>/pages/services/electronics">Lihat lebih lanjut →</a>
</div>
<div class="service-card group">
<div class="w-12 h-12 mb-6 text-primary"><span class="material-symbols-outlined text-4xl">wb_sunny</span></div>
<h3 class="text-xl font-bold mb-4">Renewable &amp; Sustainable Energy Engineering</h3>
<p class="text-slate-600 dark:text-slate-400 text-sm mb-6 leading-relaxed">Perencanaan sistem energi terbarukan, solar power, dan micro-hydropower beserta monitoring performanya.</p>
<a class="text-primary font-bold text-sm flex items-center gap-1 group-hover:gap-2 transition-all" href="<?php echo $basePath; ?>/pages/services/renewable">Lihat lebih lanjut →</a>
</div>
<div class="service-card group">
<div class="w-12 h-12 mb-6 text-primary"><span class="material-symbols-outlined text-4xl">biotech</span></div>
<h3 class="text-xl font-bold mb-4">Research, Innovation &amp; Prototyping</h3>
<p class="text-slate-600 dark:text-slate-400 text-sm mb-6 leading-relaxed">Riset terapan, pengembangan prototipe, dan validasi teknologi untuk mendukung inovasi industri.</p>
<a class="text-primary font-bold text-sm flex items-center gap-1 group-hover:gap-2 transition-all" href="<?php echo $basePath; ?>/pages/services/prototyping">Lihat lebih lanjut →</a>
</div>
<div class="service-card group">
<div class="w-12 h-12 mb-6 text-primary"><span class="material-symbols-outlined text-4xl">school</span></div>
<h3 class="text-xl font-bold mb-4">Education</h3>
<p class="text-slate-600 dark:text-slate-400 text-sm mb-6 leading-relaxed">Program pelatihan berbasis praktik dan proyek nyata di bidang software engineering, AI, IoT, dan lainnya.</p>
<a class="text-primary font-bold text-sm flex items-center gap-1 group-hover:gap-2 transition-all" href="<?php echo $basePath; ?>/pages/services/education">Lihat lebih lanjut →</a>
</div>
<div class="service-card group">
<div class="w-12 h-12 mb-6 text-primary"><span class="material-symbols-outlined text-4xl">support_agent</span></div>
<h3 class="text-xl font-bold mb-4">Technology Advisory &amp; Lifecycle Services</h3>
<p class="text-slate-600 dark:text-slate-400 text-sm mb-6 leading-relaxed">Konsultasi teknis, audit sistem, pemeliharaan, dan peningkatan performa infrastruktur teknologi.</p>
<a class="text-primary font-bold text-sm flex items-center gap-1 group-hover:gap-2 transition-all" href="<?php echo $basePath; ?>/pages/services/advisory">Lihat lebih lanjut →</a>
</div>
<div class="service-card group lg:col-start-2">
<div class="w-12 h-12 mb-6 text-primary"><span class="material-symbols-outlined text-4xl">menu_book</span></div>
<h3 class="text-xl font-bold mb-4">Academic Research Publication</h3>
<p class="text-slate-600 dark:text-slate-400 text-sm mb-6 leading-relaxed">Bimbingan penulisan proposal hibah riset, skripsi, tesis, disertasi, paten dan publikasi scopus.</p>
<a class="text-primary font-bold text-sm flex items-center gap-1 group-hover:gap-2 transition-all" href="<?php echo $basePath; ?>/pages/services/research">Lihat lebih lanjut →</a>
</div>
</div>
<div class="text-center">
<a class="inline-block px-12 py-4 bg-primary text-white rounded-lg font-bold text-xl hover:bg-blue-800 transition-all" href="https://wa.me/6285947146899">Konsultasi Sekarang</a>
</div>
</div>
</section>
<section class="py-24 bg-white dark:bg-slate-900" id="produk">
<div class="container mx-auto px-6">
<h2 class="section-title">Produk Kami</h2>
<div class="space-y-16">
<div class="text-center">
<h3 class="text-2xl font-bold mb-6">InoSakti Smart Systems</h3>
<div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-6 mb-8">
<div class="product-thumb"><img alt="P1" class="w-full h-full object-cover" src="<?php echo $basePath; ?>/assets/img/produk_1.png"/></div>
<div class="product-thumb"><img alt="P2" class="w-full h-full object-cover" src="<?php echo $basePath; ?>/assets/img/produk_2.png"/></div>
<div class="product-thumb"><img alt="P3" class="w-full h-full object-cover" src="<?php echo $basePath; ?>/assets/img/produk_3.png"/></div>
<div class="product-thumb"><img alt="P4" class="w-full h-full object-cover" src="<?php echo $basePath; ?>/assets/img/produk_4.png"/></div>
<div class="product-thumb"><img alt="P5" class="w-full h-full object-cover" src="<?php echo $basePath; ?>/assets/img/produk_5.png"/></div>
<div class="product-thumb"><img alt="P6" class="w-full h-full object-cover" src="<?php echo $basePath; ?>/assets/img/produk_6.png"/></div>
</div>
<p class="text-slate-500 text-sm mb-4">Lini produk sistem teknologi terapan yang dirancang untuk implementasi industri, komersial, dan edukasi profesional.</p>
<a class="text-primary font-bold" href="<?php echo $basePath; ?>/pages/products/shop?category=smart-systems">Lihat lebih lanjut →</a>
</div>
<div class="text-center">
<h3 class="text-2xl font-bold mb-6">Electronic Components &amp; Technology Supply</h3>
<?php
$electronicsShowcase = [
    ['name' => 'Arduino Nano', 'image' => 'Arduino-Nano-1.png'],
    ['name' => 'STM32 Blue Pill', 'image' => 'STM32-Blue-Pill-1.png'],
    ['name' => 'Raspberry Pi 4', 'image' => 'Raspberrry-PI-4-1.png'],
    ['name' => 'Sensor pH Air', 'image' => 'Sensor-PH-Air-1.png'],
    ['name' => 'Sensor Suhu DS18B20', 'image' => 'DS18B20-1.png'],
    ['name' => 'PCB Matrix 9 x 12 cm', 'image' => 'PCB-Matrix-9x12cm-1.png'],
    ['name' => 'RGB LED', 'image' => 'RGB-LED-1.png'],
    ['name' => 'SanDisk Ultra 32GB', 'image' => 'SanDisk-Ultra-32GB-1.png'],
    ['name' => 'Adaptor Taffware 12VDC', 'image' => 'Taffware-12VDC-Adaptor-1.png'],
    ['name' => 'Steker Broco Arde', 'image' => 'Steker-Broco-Arde-1.png'],
    ['name' => 'Duradus Jumbo', 'image' => 'Duradus-Jumbo-1.png'],
    ['name' => 'Duradus Mini', 'image' => 'Duradus-Mini-1.png'],
];
?>
<div class="electronics-carousel mb-8" role="region" aria-label="Showcase produk komponen elektronik">
<div class="electronics-carousel-track">
<?php foreach ([false, true] as $duplicate): ?>
<div class="electronics-carousel-group"<?= $duplicate ? ' aria-hidden="true"' : '' ?>>
<?php foreach ($electronicsShowcase as $product): ?>
<div class="electronics-carousel-item">
<img
alt="<?= $duplicate ? '' : htmlspecialchars($product['name']) ?>"
decoding="async"
loading="lazy"
src="<?php echo $basePath; ?>/assets/img/product-image/electronics/<?= rawurlencode($product['image']) ?>"
/>
</div>
<?php endforeach; ?>
</div>
<?php endforeach; ?>
</div>
</div>
<p class="text-slate-500 text-sm mb-4">Penyediaan komponen dan perangkat elektronik berkualitas untuk kebutuhan pengembangan dan integrasi sistem.</p>
<a class="text-primary font-bold" href="<?php echo $basePath; ?>/pages/products/shop?category=components">Lihat lebih lanjut →</a>
</div>
<div class="text-center pt-8">
<a href="<?php echo $basePath; ?>/pages/products/shop?category=all" class="px-10 py-4 bg-primary text-white rounded-lg font-bold hover:bg-blue-800 transition-all inline-block">Belanja Sekarang</a>
</div>
</div>
</div>
</section>
<section class="py-24 bg-slate-900 text-white" id="portofolio">
<div class="container mx-auto px-6">
<div class="flex items-center justify-between mb-12">
<h2 class="text-4xl lg:text-5xl font-black">Portofolio</h2>
<div class="flex gap-2">
<button class="w-10 h-10 rounded-full border border-slate-700 flex items-center justify-center hover:bg-white hover:text-slate-900 transition-all"><span class="material-symbols-outlined">chevron_left</span></button>
<button class="w-10 h-10 rounded-full bg-primary flex items-center justify-center hover:bg-blue-500 transition-all"><span class="material-symbols-outlined">chevron_right</span></button>
</div>
</div>
<div class="grid grid-cols-1 md:grid-cols-3 gap-8">
<div class="group">
<div class="rounded-2xl overflow-hidden mb-6 aspect-video">
<img alt="P1" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" src="<?php echo $basePath; ?>/assets/img/portofolio_solarpanelsystem.png"/>
</div>
<h3 class="text-xl font-bold mb-2">Solar Panel System for Greenhouse</h3>
<p class="text-slate-400 text-sm mb-4 leading-relaxed">Solar Panel System menggunakan MPPT dan baterai LiPo.</p>
<a class="text-primary font-bold text-sm" href="#">Lihat lebih lanjut →</a>
</div>
<div class="group">
<div class="rounded-2xl overflow-hidden mb-6 aspect-video">
<img alt="P2" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" src="<?php echo $basePath; ?>/assets/img/portofolio_smartaeroponic.jpeg"/>
</div>
<h3 class="text-xl font-bold mb-2">Smart Aeroponic &amp; AI-Driven Nutrition System</h3>
<p class="text-slate-400 text-sm mb-4 leading-relaxed">AI Driven Nutrition System Menggunakan YOLO.</p>
<a class="text-primary font-bold text-sm" href="#">Lihat lebih lanjut →</a>
</div>
<div class="group">
<div class="rounded-2xl overflow-hidden mb-6 aspect-video">
<img alt="P3" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" src="<?php echo $basePath; ?>/assets/img/portofolio_smartgreenhousecontrol.jpeg"/>
</div>
<h3 class="text-xl font-bold mb-2">Smart Greenhouse Control</h3>
<p class="text-slate-400 text-sm mb-4 leading-relaxed">Sistem monitoring terpadu berbasis cloud untuk kontrol otomatis.</p>
<a class="text-primary font-bold text-sm" href="#">Lihat lebih lanjut →</a>
</div>
</div>
</div>
</section>
<section class="py-24 bg-[#f8fafc] dark:bg-slate-900/50" id="ecommerce">
<div class="container mx-auto px-6">
<h2 class="section-title">Ecommerce</h2>
<div class="grid grid-cols-1 sm:grid-cols-3 gap-8">
<div class="bg-white dark:bg-slate-800 p-10 rounded-2xl border border-slate-100 dark:border-slate-700 text-center hover:shadow-lg transition-all">
<img alt="Shopee" class="h-16 mx-auto mb-6" src="<?php echo $basePath; ?>/assets/img/ecommerce_shopee.png"/>
<h4 class="text-2xl font-bold mb-4">Shopee</h4>
<a class="text-primary font-bold text-sm" href="https://shopee.co.id/inosakti" target="_blank" rel="noopener">Lihat lebih lanjut →</a>
</div>
<div class="bg-white dark:bg-slate-800 p-10 rounded-2xl border border-slate-100 dark:border-slate-700 text-center hover:shadow-lg transition-all">
<img alt="Tokopedia" class="h-16 mx-auto mb-6" src="<?php echo $basePath; ?>/assets/img/ecommerce_tokopedia.png"/>
<h4 class="text-2xl font-bold mb-4">Tokopedia</h4>
<a class="text-primary font-bold text-sm" href="https://www.tokopedia.com/inosakti-engineering" target="_blank" rel="noopener">Lihat lebih lanjut →</a>
</div>
<div class="bg-white dark:bg-slate-800 p-10 rounded-2xl border border-slate-100 dark:border-slate-700 text-center hover:shadow-lg transition-all">
<div class="w-16 h-16 bg-slate-100 dark:bg-slate-700 rounded-full flex items-center justify-center mx-auto mb-6">
<span class="material-symbols-outlined text-4xl text-slate-900 dark:text-white">shopping_cart</span>
</div>
<h4 class="text-2xl font-bold mb-4">Web Shopping</h4>
<a class="text-primary font-bold text-sm" href="https://www.instagram.com/inosaktitech" target="_blank" rel="noopener">Lihat lebih lanjut →</a>
</div>
</div>
</div>
</section>
<section class="py-24 bg-white dark:bg-slate-900" id="social">
<div class="container mx-auto px-6">
<h2 class="section-title">Sosial Media</h2>
<div class="grid grid-cols-1 sm:grid-cols-3 gap-8">
<div class="bg-[#f8fafc] dark:bg-slate-800 p-10 rounded-2xl border border-slate-100 dark:border-slate-700 text-center hover:shadow-lg transition-all">
<div class="w-20 h-20 mx-auto mb-6">
    <img src="<?php echo $basePath; ?>/assets/img/sosial_instagram.png" alt="Instagram" class="w-full h-full object-contain" />
</div>
<h4 class="text-2xl font-bold mb-4">Instagram</h4>
<a class="text-primary font-bold text-sm" href="https://web.facebook.com/profile.php?id=61582755778322" target="_blank" rel="noopener">Lihat lebih lanjut →</a>
</div>
<div class="bg-[#f8fafc] dark:bg-slate-800 p-10 rounded-2xl border border-slate-100 dark:border-slate-700 text-center hover:shadow-lg transition-all">
<div class="w-20 h-20 mx-auto mb-6">
    <img src="<?php echo $basePath; ?>/assets/img/sosial_tiktok.png" alt="Tiktok" class="w-full h-full object-contain" />
</div>
<h4 class="text-2xl font-bold mb-4">Tiktok</h4>
<a class="text-primary font-bold text-sm" href="#">Lihat lebih lanjut →</a>
</div>
<div class="bg-[#f8fafc] dark:bg-slate-800 p-10 rounded-2xl border border-slate-100 dark:border-slate-700 text-center hover:shadow-lg transition-all">
<div class="w-20 h-20 mx-auto mb-6">
    <img src="<?php echo $basePath; ?>/assets/img/sosial_facebook.png" alt="Facebook" class="w-full h-full object-contain" />
</div>
<h4 class="text-2xl font-bold mb-4">Facebook</h4>
<a class="text-primary font-bold text-sm" href="#">Lihat lebih lanjut →</a>
</div>
</div>
</div>
</section>
<section class="py-24 bg-[#f8fafc] dark:bg-slate-900/50" id="mitra">
<div class="container mx-auto px-6">
<h2 class="section-title">Mitra &amp; Pelanggan Kami</h2>
<div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-8 items-center justify-items-center">
<img alt="P1" class="h-20 w-auto object-contain" src="<?php echo $basePath; ?>/assets/img/mitra_ambatech.jpeg"/>
<img alt="P2" class="h-20 w-auto object-contain" src="<?php echo $basePath; ?>/assets/img/mitra_atasi.jpg"/>
<img alt="P3" class="h-20 w-auto object-contain" src="<?php echo $basePath; ?>/assets/img/mitra_indomaker.png"/>
<img alt="P4" class="h-20 w-auto object-contain" src="<?php echo $basePath; ?>/assets/img/mitra_moenadi.png"/>
<img alt="P5" class="h-20 w-auto object-contain" src="<?php echo $basePath; ?>/assets/img/mitra_polban.png"/>
<img alt="P6" class="h-20 w-auto object-contain" src="<?php echo $basePath; ?>/assets/img/mitra_polines.png"/>
<img alt="P7" class="h-20 w-auto object-contain" src="<?php echo $basePath; ?>/assets/img/mitra_pppayakumbuh.png"/>
<img alt="P8" class="h-20 w-auto object-contain" src="<?php echo $basePath; ?>/assets/img/mitra_unand.png"/>
<img alt="P9" class="h-20 w-auto object-contain" src="<?php echo $basePath; ?>/assets/img/mitra_unsiq.png"/>
<img alt="P10" class="h-20 w-auto object-contain" src="<?php echo $basePath; ?>/assets/img/mitra_wjd.png"/>
<img alt="Logo InoSakti" class="h-32 w-auto object-contain" src="<?php echo $basePath; ?>/assets/img/logo_inosakti.png"/>
<img alt="Logo Plantara" class="h-24 w-auto object-contain" src="<?php echo $basePath; ?>/assets/img/logo_plantara.png"/>
</div>
</div>
</section>
<section class="py-24 bg-white dark:bg-slate-900" id="testimonial">
<div class="container mx-auto px-6">
<h2 class="section-title">Testimonial</h2>
<div class="flex flex-col lg:flex-row gap-12 items-center">
<div class="lg:w-1/3">
<h3 class="text-2xl font-bold mb-6">Ratusan Pelanggan dan Mitra yang mempercayai InoSakti</h3>
<div class="flex gap-4">
<button class="w-12 h-12 rounded-full border-2 border-primary text-primary flex items-center justify-center hover:bg-primary hover:text-white transition-all">
<span class="material-symbols-outlined">arrow_back</span>
</button>
<button class="w-12 h-12 rounded-full bg-primary text-white flex items-center justify-center hover:bg-blue-800 transition-all">
<span class="material-symbols-outlined">arrow_forward</span>
</button>
</div>
</div>
<div class="lg:w-2/3 grid grid-cols-1 md:grid-cols-2 gap-8">
<div class="bg-white dark:bg-slate-800 p-8 rounded-3xl border border-slate-100 dark:border-slate-700 relative shadow-sm">
<div class="flex items-center gap-4 mb-6">
<img alt="ATASI" class="w-16 h-16 object-contain" src="<?php echo $basePath; ?>/assets/img/mitra_atasi.jpg"/>
<div>
<h4 class="font-bold">Kelompok Tani ATASI</h4>
<p class="text-sm text-slate-500">Bapak Tommy</p>
</div>
</div>
<p class="text-slate-600 dark:text-slate-400 leading-relaxed italic">"InoSakti sangat membantu kami dalam otomatisasi aeroponik kentang G0"</p>
</div>
<div class="bg-white dark:bg-slate-800 p-8 rounded-3xl border border-slate-100 dark:border-slate-700 relative shadow-sm">
<div class="flex items-center gap-4 mb-6">
<img alt="Polban" class="w-16 h-16 object-contain" src="<?php echo $basePath; ?>/assets/img/mitra_polban.png"/>
<div>
<h4 class="font-bold">Politeknik Negeri Bandung</h4>
<p class="text-sm text-slate-500">Prof. Dr. Ir. Rachmad Imbang</p>
</div>
</div>
<p class="text-slate-600 dark:text-slate-400 leading-relaxed italic">"Kami sangat mengapresiasi teknologi dan pengembangan InoSakti."</p>
</div>
</div>
</div>
</div>
</section>
<section class="py-24 bg-[#f8fafc] dark:bg-slate-900/50" id="special-partners">
<div class="container mx-auto px-6">
<h2 class="section-title">Special Partners</h2>
<div class="flex flex-col lg:flex-row items-center gap-16">
<div class="w-full lg:w-1/3">
<img alt="Plantara Logo" class="w-full max-w-sm mx-auto" src="<?php echo $basePath; ?>/assets/img/logo_plantara.png"/>
</div>
<div class="w-full lg:w-2/3">
<h2 class="text-7xl font-black mb-4">Plantara</h2>
<h3 class="text-2xl text-green-600 font-bold mb-8 italic">Planting The Seeds For Nusantara</h3>
<p class="text-lg text-slate-600 dark:text-slate-300 leading-relaxed mb-10 max-w-2xl">
                        Agrotechnology &amp; Smart Farming Solutions delivering modern cultivation systems, greenhouse infrastructure, sustainable farming products, and agricultural supplies across hydroponic, aeroponic, aquaponic, and precision agriculture technologies.
                    </p>
<button class="px-8 py-4 bg-green-600 text-white font-bold rounded-lg hover:bg-green-700 transition-all">
                        Kenali lebih lanjut →
                    </button>
</div>
</div>
</div>
</section>
<?php include __DIR__.'/inc/footer.php'; ?>
