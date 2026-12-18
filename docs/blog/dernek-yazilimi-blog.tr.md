# LKD'nin Portalı Artık Her Derneğin Olabilir

Bir derneğin yönetimini devralan herkes aynı tabloyla karşılaşıyor. Üye listesi bir Excel dosyasında, aidat takibi bir diğerinde, bağışlar banka ekstresinde, yazışmalar ise bir klasörde duruyor. Yönetim kurulu değiştiğinde bu dosyaların hangisinin güncel olduğunu bilen kişi çoğu zaman tek bir gönüllü oluyor.

Bu dağınıklığı tek bir yerde toplamak için **Dernek Yazılımı** adını verdiğim bir uygulama geliştirdim. Linux Kullanıcıları Derneği'nin (LKD) ihtiyacından doğdu. Bugün LKD ve Pardus Kullanıcıları Derneği'nin (PKD) kullandığı portalla aynı kodu taşıyor.

- **Kaynak kodları:** https://github.com/dernekyazilimi/dernekyazilimi
- **Proje sitesi:** https://www.dernekyazilimi.org.tr/

Bu yazı, bir dernek yöneticisi olarak "bizim de buna ihtiyacımız var mı?" diye soranlar için.

## Nasıl başladı?

Proje, LKD için bir gönüllü havuzu kurmak amacıyla başladı. Adı da buydu: "Gönüllü Sistemi". Gönüllülerin kaydını almak ve onlara ulaşabilmek ilk hedefti.

Sonradan eklenen bazı özellikler dernek üyelerini de kapsamaya başladı. Gönüllü kaydı için kurulan altyapı üyelik başvurusunu, üye bilgilerini ve iletişimi de taşıyabiliyordu. Sistem adım adım gönüllülerden üyelere doğru genişledi.

Bir süre sonra hedef değişti: LKD'nin kullandığı Fonzip'in yerini alacak şekilde düzenledim. Aidat, bağış ve üyelik işleri portala taşınıyor.

## Şu an durum ne?

Dürüst olmak gerekirse LKD henüz tamamen geçmedi, geçiş sürüyor. PKD ise yazılımı baştan sona kullanıyor. Kullanıcı sayısı az olduğu için küçük bir derneğin günlük işleyişini görmek açısından iyi bir örnek. LKD tamamen geçtiğinde kullanıcı sayısı belirgin biçimde artacak.

Yani ortada denenmemiş bir fikir değil, gerçek derneklerin günlük işinde çalışan bir yazılım var. Ama LKD'nin ölçeğinde tam yük henüz üzerine binmedi. Bunu saklamak istemiyorum.

## Bir dernekte neleri çözüyor?

Yazılım modüllerden oluşuyor. Derneğinizin ihtiyacı olanı açıyor, olmayanı kapalı bırakıyorsunuz.

- **Üyelik:** Çevrimiçi başvuru, referans onayı, giriş aidatı ve yönetim kurulu kararı tek akışta ilerliyor. Başvuranın formu PDF olarak alınabiliyor. Kâğıtla gelen başvurular yönetimden girilebiliyor. Üyelik tarihçesi tutuluyor. DERBİS'ten alınan üye listesi içe aktarılabiliyor.
- **Aidat:** Yıllık aidat üyelere toplu olarak yazılıyor. Üye borcunu kendi sayfasından kartla ya da havaleyle ödüyor. Borçlulara hatırlatma gidiyor. Muafiyetler yıl aralığıyla tanımlanıyor.
- **Bağış:** Hesap açmadan bağış yapılabilen bir sayfa, kartla ya da havale referans koduyla bağış, bağış amaçları ve teşekkür e-postası.
- **Gönüllülük ve diğer işler:** Gönüllü kaydı, duyurular, seminer talepleri, temsilcilikler ve sanal kimlik kartı.
- **Toplu e-posta ve SMS:** Etiket, il, sıfat, aidat borcu gibi ölçütlerle alıcı seçiliyor. İletişim izni olmayanlara pazarlama niteliğinde mesaj gitmiyor.
- **Resmî yazışma:** Giden yazılara sayı veriliyor, PDF hazırlanıyor ve e-Yazışma paketi (.eyp) oluşturulabiliyor.

Bunların yanında her işlem kayıt altına alınıyor, e-posta şablonları yönetimden düzenlenebiliyor ve kişisel veri silme talepleri (KVKK) yönetim ekranından karşılanıyor. Silinen kayıtlar bir çöp kutusunda bekliyor, yanlışlıkla silineni geri getirmek mümkün.

## Excel'den ya da başka bir yazılımdan geçiş

Elinizde veri varsa sıfırdan başlamanız gerekmiyor. DERBİS'in "Kurum Üyelik Listesi" çıktısı önizleme ve onay adımıyla içe aktarılıyor.

Daha önce Fonzip kullanıyorsanız kişileri, üyelikleri, aidat ve bağış kayıtlarını aktaran bir modül de var. Bu modülü LKD'nin geçişi için yazdım. Aktarım tekrar çalıştırıldığında aynı kaydı ikinci kez açmıyor, yalnız yenileri ekliyor. Böylece geçişi tek seferde, "ya bir şey eksik kalırsa" kaygısıyla yapmak zorunda kalmıyorsunuz.

## Ücretsiz, açık kaynak, sizin sunucunuzda

Dernek Yazılımı'nı kendiniz kurmak istediğiniz sürece ücretsiz indirip kurabilirsiniz. Kaynak kodu GPLv3 lisansıyla açık, dilediğiniz gibi inceleyip derneğinize göre düzenleyebilirsiniz. Verileriniz sizin sunucunuzda duruyor. Bir firmanın fiyat politikasına ya da kapanma kararına bağlı kalmıyorsunuz.

Bunun bir karşılığı da var: kurulum, yedekleme ve güncellemeler sizin sorumluluğunuzda. Kurulumu kendiniz yapmak istemiyorsanız [Kale Host üzerinden ücretli kurulum hizmeti](https://www.kalehost.net/dernek-yazilimi) de veriyoruz. Yazılımın kendisi yine ücretsiz, ödediğiniz şey kurulum emeği.

Dernek adı, e-posta adresleri ya da logo kodun içine gömülü değil, kurum ayarlarından geliyor. Bu yüzden LKD'ye özgü olmayan her şey, başka bir dernekte ayar değiştirilerek kullanılabiliyor.

## Kurulum

Uygulamayı Laravel ile geliştirdim. Kurulumu kolaylaştırmak için tarayıcıdan çalışan bir **kurulum sihirbazı** hazırladım. Sunucuda yalnızca tek bir dosya, `public/install.php` yeterli.

1. Web sunucusunun belge kökünü bir `public/` klasörüne bağlayın ve `install.php` dosyasını oraya koyun. Web sunucusunun kullanıcısı bu klasörün **bir üstüne** yazabilmeli.
2. Tarayıcıdan `https://alanadi/install.php` adresini açın. Kurulum anahtarı, `public/` klasörünün bir üstündeki `.install/key` dosyasında duruyor.
3. Sihirbaz uygulamayı GitHub'dan indirip açıyor, `composer install` çalıştırıyor (sunucuda composer yoksa `composer.phar` dosyasını kendisi indirip imzasını doğruluyor), `.env` dosyasını yazıyor, veritabanını kuruyor, modülleri açıyor ve ilk Sahip hesabını oluşturuyor. İş bitince kendini siliyor.
4. Son ekrandaki zamanlayıcı ve kuyruk satırlarını cron'a ekleyin.

Sunucuda PHP 8.4 (hem web hem komut satırı) ve MySQL gerekiyor. `intl`, `gd`, `pdo_mysql`, `mbstring`, `openssl`, `curl` ve `fileinfo` eklentilerini sihirbaz kendisi denetliyor, eksik varsa söylüyor.

Sihirbazı kullanmak istemeyenler için elle kurulum da mümkün. Kaynak kodunu `git clone` ile alıp `composer install` ve `php artisan migrate` ile ilerleyebilirsiniz. Adımlar [INSTALLING.md](https://github.com/dernekyazilimi/dernekyazilimi/blob/main/INSTALLING.md) ve [kurulum rehberinde](https://www.dernekyazilimi.org.tr/kurulum/) yazılı.

Modülleri kurulumdan sonra **Ayarlar > Modüller** ekranından, yönetim panelinden açıp kapatabiliyorsunuz. Yeni kurulum çekirdek ve yönetim paneliyle başlıyor. Üyelik, aidat, bağış gibi modülleri ihtiyacınıza göre siz açıyorsunuz.

## Bundan sonra

Önceliğim LKD'nin geçişini tamamlamak. Gerçek yük altında ortaya çıkacak eksikleri ve hataları bu süreçte görüp düzelteceğim.

Bunun dışında başka derneklerin kullanmaya başlamasını istiyorum. Bir derneğin ihtiyacı çoğu zaman başka bir derneğin de ihtiyacı. Eksik bulduğunuz bir şey olursa GitHub üzerinden bildirebilir, katkı gönderebilirsiniz.

Kaynak kodları GitHub'da:

**https://github.com/dernekyazilimi/dernekyazilimi**

Kurulum hizmeti için [kalehost.net/dernek-yazilimi](https://www.kalehost.net/dernek-yazilimi) adresine bakabilir, sorularınız için bana ulaşabilirsiniz.

---

**Önerilen SEO başlığı:** Dernek Yönetim Yazılımı – Ücretsiz, Açık Kaynak, Kendi Sunucunuzda

**Önerilen meta açıklaması:** Üyelik, aidat, bağış ve resmî yazışmayı tek yerde toplayan, ücretsiz indirilip kendi sunucunuza kurulabilen açık kaynaklı dernek yazılımı.

**Önerilen URL:** `/dernek-yazilimi`
