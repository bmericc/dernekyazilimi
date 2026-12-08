# Güvenilir kök sertifikalar

İmzacı ve zaman damgası sertifikaları bu dizindeki kök sertifikalara zincirlenir
(`config/belge.php`, `guvenilir_kokler`, `IMZA_KOK_DIZINI`). Dosyalar `.pem`, `.crt` ya da
`.cer` uzantılı olabilir; PEM ya da DER kodlu. Dizinde kök varken zinciri bu köklerden
birine ulaşmayan imzacı sertifikası reddedilir; dizin boşken yalnız iptal edilmiş ya da
süresi dolmuş sertifikalar reddedilir.

BTK'nın lisanslı elektronik sertifika hizmet sağlayıcıları listesindeki sekiz ESHS'nin
kökleri, 13.11.2026'da her birinin kendi deposundan indirildi. EGMSM, Kamu SM köklerini
kullanır. Süresi dolmuş kökler, o dönemde imzalanıp zaman damgası taşıyan eski paketleri
denetleyebilmek için tutulur.

| Dosya | Kaynak | Geçerlilik sonu | SHA-256 |
|---|---|---|---|
| `arkimza-kok-ecc-s1.pem` | repo.arkimza.com | 2033-08-04 | `8cf7a633796d0da190a6e357042175240dab51b9d48dd4bc477c15448f4b41e9` |
| `arkimza-kok-rsa-s1.pem` | repo.arkimza.com | 2033-06-17 | `ce275f74b9bcf5eba509548e9a8d79e9c6a3e881de8fffc205841a31c2ccf5fd` |
| `ayyildiz-kok-s1.pem` | ayyildizimza.com.tr | 2031-05-31 | `5adc90bb1344b3cc80b849523d01447caf18cec0f9e0666cd6886c347a76ec3d` |
| `ebg-kok.pem` | e-tugra.com.tr, rep.e-tugra.com | 2016-08-14 | `35ae5bddd8f7ae635cffba5682a8f00b95f48462c7108ee9a0e5292b074aafb2` |
| `eguven-kok-2017a.pem` | e-guven.com/kok-sertifikalar | 2017-01-04 | `e609078465a419780cb6ac4c1c0bfb4653d9d9cc6eb3946eb7f3d69997bad598` |
| `eguven-kok-2017b.pem` | e-guven.com/kok-sertifikalar | 2017-12-02 | `858751f392342605d2649b7dcdfb36dbe27a1a3971583d6cb4eb46c99f6f2a86` |
| `eguven-kok-s2.pem` | e-guven.com/kok-sertifikalar | 2023-03-10 | `732ff5bc473c33efaad9b187fb459a732ffbeea59df0fdfb8e2fb5def4032afe` |
| `eguven-kok-s3.pem` | e-guven.com/kok-sertifikalar | 2023-03-10 | `82d42db3d657f1944e65c192b1dd58db8df8417b89165b045f5c6a70c5f8939e` |
| `eguven-kok-s6.pem` | e-guven.com/kok-sertifikalar | 2030-01-09 | `234bbda1854046b5cf2d5dbb25cdf99d7c745623678c7630bd9cec56374cafad` |
| `eguven-kok-s7.pem` | e-guven.com/kok-sertifikalar | 2030-03-23 | `b14cd86952988fac8699fd5f333049d5d1914aa68af06c54e5edae5fb047d5b6` |
| `eguven-kok-s8.pem` | e-guven.com/kok-sertifikalar | 2036-05-02 | `84e78ae27cc3d13745e24b2ae55c79613d525835ff91dd960baa219b9c817e36` |
| `eimzatr-kok-s1.pem` | e-imzatr.com.tr | 2023-10-30 | `7980cfea413ef7712ec1f6b1675be3932a3ec1942641855eca2f2bcf764ece3b` |
| `eimzatr-kok-s2.pem` | e-imzatr.com.tr | 2028-01-15 | `2c6e22a903ce2aec7251318a68175776db9062c885e9d8990a0e79b77ac07207` |
| `eimzatr-kok-s3.pem` | e-imzatr.com.tr | 2030-12-07 | `3b7a3c2fd82480e3e96d2dc89186b1710cd92864b1648f77f92d84a99a5294ed` |
| `etugra-kok-2013.pem` | e-tugra.com.tr, rep.e-tugra.com | 2023-03-03 | `b0bfd52bb0d7d9bd92bf5d4dc13da255c02c542f378365ea893911f55e55f23c` |
| `etugra-kok-nes-ecc-v3.pem` | e-tugra.com.tr, rep.e-tugra.com | 2030-02-28 | `1cb8df3ef244b47cbb99cc5da826b1bd673459f22cb784d23c70c95e6772cfd4` |
| `etugra-kok-nes-rsa-v3.pem` | e-tugra.com.tr, rep.e-tugra.com | 2030-02-28 | `f0722f1b0ba2da29c6a7eeaf912054c556c606ac1b95b74532ac7f81b92df69e` |
| `kamusm-kok-s3.pem` | sertifikalar.kamusm.gov.tr | 2017-08-21 | `e4c73430d7a5b50925df43370a0d216e9a79b9d6db8373a0c69eb1cc31c7c52a` |
| `kamusm-kok-s4.pem` | sertifikalar.kamusm.gov.tr | 2022-05-09 | `fb3d224bbc9b70b0d11929865e23d3993145b0d45b0cc54a3b8db0b55cd7c90c` |
| `kamusm-kok-s5.pem` | sertifikalar.kamusm.gov.tr | 2023-01-13 | `0f41d3bdb0687fd825303974cd052ccaca0a03b4125a2fd4a18f5063512318f3` |
| `kamusm-kok-s6.pem` | sertifikalar.kamusm.gov.tr | 2029-08-06 | `aa466d3b528dc947c7e1dca594c0deb4a1d2b987c119125fcd7435de92a23c60` |
| `kamusm-kok-s7.pem` | sertifikalar.kamusm.gov.tr | 2035-09-22 | `23044f859844c23a2d082e518627fe8d69f5b21a7f7af30ce204434c4055387d` |
| `kamusm-ara-nes-s6.pem` | depo.kamusm.gov.tr/nes/neshs.v6.crt (ara sertifika) | 2029-08-06 | `062782a715b1b5fc794aedf25396dd3d2ffbe2fad202e5567273a0e13bfe16f9` |
| `kamusm-ara-emuhur-s1.pem` | depo.kamusm.gov.tr/emuhur/emuhur.v1.crt (ara sertifika) | 2029-08-06 | `530b61e374ac005bffe94152b4eb8a1f378468efc1cf98e31b746e8d50f5c68c` |
| `turktrust-kok-h4.pem` | turktrust.com.tr/sertifikalar | 2023-04-28 | `5faeefdf34fdcfd001469783b5434684bda59739eecfeb55e38f392f1cd38f9a` |
| `turktrust-kok-h5.pem` | turktrust.com.tr/sertifikalar | 2023-04-28 | `49351b903444c185ccdc5c693d24d8555cb208d6a8141307699f4af063199d78` |
| `turktrust-kok-h6.pem` | turktrust.com.tr/sertifikalar | 2023-12-16 | `8de78655e1be7f7847800b93f694d21d368cc06e033e7fab04bb5eb99da6b700` |
| `turktrust-kok-h7.pem` | turktrust.com.tr/sertifikalar | 2030-03-03 | `9af399d1773a43c6f5c81831443ec5d6d2ce6a9c9e61dcad232dc1005443d413` |
| `turktrust-kok-h8.pem` | turktrust.com.tr/sertifikalar | 2030-04-07 | `f229037c969cdd0ce2c5f969d4fae60963425e99ff8c0c4bb78b4556eabd0ac9` |

Yeni bir kök yayımlandığında (ör. bir ESHS'nin kök anahtar değişimi) dosyayı bu dizine
ekleyip parmak izini ESHS'nin HTTPS sayfasında yayımlanan değerle karşılaştırın.
