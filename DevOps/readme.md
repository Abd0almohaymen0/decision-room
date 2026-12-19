# حلقة بحث: DevOps — مقرر ويب 4 (Web 4)

&lt;div dir=&quot;rtl&quot;&gt;

## معلومات التكليف

| البند | التفاصيل |
| :--- | :--- |
| **المصطلح التقني** | **DevOps** (Development + Operations) |
| **المقرر الدراسي** | ويب 4 (Web 4) |
| **إعداد الطالب** | عبد المهيمن السمعو (`Abd0almohaymen0`) |
| **إشراف** | م. عبد الله الحاج عمر |
| **تاريخ إعداد البحث والتحقق من الأسعار** | 19 ديسمبر 2026 |

---

## محتويات المجلد

| الملف | الوصف |
| :--- | :--- |
| `devops-research-abdulmohaymen-alsamou.docx` | ملف حلقة البحث الأكاديمية الكاملة (جاهز للتحويل إلى PDF) وفق المحاور الـ 11 المطلوبة |
| `devops-research-abdulmohaymen-alsamou.pdf` | النسخة النهائية بصيغة PDF (بعد التصدير من Word) |
| `devops-presentation-abdulmohaymen-alsamou.pptx` | العرض التقديمي الاحترافي (6 شرائح قابلة للشرح خلال 7 دقائق مع ملاحظات المتحدث) |
| `README.md` | ملف التوثيق التعريفي لمحتويات حلقة البحث |

---

## ملخص المحاور المغطّاة في البحث

1. **التعريف:** أصل تسمية DevOps ونشأته عام 2009 كثقافة وممارسات وأدوات توحّد التطوير والتشغيل.
2. **الهدف من وجوده:** حل مشكلة «جدار الارتباك» وظاهرة «يعمل على جهازي» وبطء الإطلاقات اليدوية.
3. **الوظيفة:** دورة الحياة الثمانية المستمرة (`Plan • Code • Build • Test • Release • Deploy • Operate • Monitor`) وأحدث توجهات 2025–2026 (`CI/CD`, `Docker`, `IaC`, `DevSecOps`, `AIOps`).
4. **أين يُستخدم:** أمثلة عالمية حقيقية (`Netflix`, `Amazon`, `Spotify`) والمشاريع الناشئة.
5. **الفائدة العملية:** أثر DevOps على المطور والشركة والمستخدم النهائي وفق مؤشرات تقرير **Google Cloud DORA 2024**.
6. **طريقة الاستخدام:** خطوات عملية متدرجة لتبني DevOps من Git وحتى النشر والمراقبة.
7. **البدائل:** مقارنة شاملة بين DevOps وكل من `Waterfall/ITIL` و`Agile` و`SRE` و`Platform Engineering` و`NoOps`.
8. **مجاني أم مدفوع:** مقارنة محدثة بتاريخ **19 ديسمبر 2026** لباقات `GitHub Actions` و`GitLab CI/CD` و`Azure DevOps` و`Docker` و`AWS CodePipeline` و`Jenkins`.
9. **المثال العملي (Demo):** بناء خط `CI/CD` مجاني عبر **GitHub Actions + GitHub Pages** لفحص صفحة ويب (`index.html`) ونشرها تلقائياً خلال 25 ثانية عند كل `git push`.
10. **الرأي الشخصي:** متى يُنصح باستخدام DevOps، ومتى يُفضل تجنّب تعقيده، وأبرز تحدياته.
11. **المصادر:** توثيق رسمي كامل مع الروابط المباشرة.

---

## كود المثال العملي السريع (`.github/workflows/deploy.yml`)

```yaml
name: Auto Check & Deploy Website

on:
  push:
    branches: [ main ]

permissions:
  contents: read
  pages: write
  id-token: write

jobs:
  check-and-deploy:
    runs-on: ubuntu-latest
    steps:
      - name: 1. Download Repository Code
        uses: actions/checkout@v4

      - name: 2. Simple Quality Check (CI)
        run: |
          test -s index.html && grep -qi "<html" index.html
          echo "HTML check passed successfully!"

      - name: 3. Publish Live to GitHub Pages (CD)
        uses: actions/upload-pages-artifact@v3
        with:
          path: '.'

      - name: 4. Deploy Site
        uses: actions/deploy-pages@v4
```

---

## المصادر الرسمية الرئيسية

- [AWS — What is DevOps?](https://www.google.com/search?q=https%3A%2F%2Faws.amazon.com%2Fdevops%2Fwhat-is-devops%2F)
- [Microsoft Azure — What is DevOps?](https://www.google.com/search?q=https%3A%2F%2Fazure.microsoft.com%2Fen-us%2Fresources%2Fcloud-computing-dictionary%2Fwhat-is-devops)
- [Google Cloud DORA — Accelerate State of DevOps Report 2024](https://services.google.com/fh/files/misc/2024_final_dora_report.pdf)
- [GitHub Actions Billing & 2026 Pricing](https://docs.github.com/billing/managing-billing-for-github-actions/about-billing-for-github-actions)
- [GitLab Official Pricing](https://about.gitlab.com/pricing/)
- [Azure DevOps Services Pricing](https://azure.microsoft.com/en-us/pricing/details/devops/azure-devops-services/)
- [Docker Official Pricing](https://www.docker.com/pricing/)
- [AWS CodePipeline Pricing](https://aws.amazon.com/codepipeline/pricing/)

&lt;/div&gt;
