<!doctype html>
<html lang="fa" dir="rtl">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#174a45">
    <title>میانگین قیمت ملک</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <main class="wrap">
        <header><span class="eyebrow">جست‌وجوی هوشمند ملک</span>
            <h1>قیمت‌ها را بهتر بشناسید.</h1>
            <p>فیلترهای مورد نظرتان را انتخاب کنید و میانگین قیمت آگهی‌های خرید آپارتمان را ببینید.</p>
        </header>
        <form id="form">
            <section class="card">
                <div class="sectionhead"><span>۰۱</span>
                    <div>
                        <h2>موقعیت ملک</h2>
                        <p>شهر و محله‌های مورد نظر را انتخاب کنید.</p>
                    </div>
                </div><label for="citySearch">جست‌وجوی شهر</label><input id="citySearch" type="text" placeholder="نام شهر را بنویسید" autocomplete="off"><span id="citySearchStatus" class="city-search-status" role="status"></span><label for="city" class="city-label">شهر</label><select id="city" required>
                    <option value="">در حال دریافت شهرها...</option>
                </select>
                <p id="placesStatus" class="places-status" role="status">در حال دریافت فهرست شهرها...</p>
                <div class="district-header"><label for="districtSearch">محله‌ها <small>انتخاب چند محله امکان‌پذیر است</small></label><span id="selectedCount">۰ انتخاب</span></div><input id="districtSearch" placeholder="جست‌وجوی محله" autocomplete="off">
                <div id="districts" class="districts">ابتدا شهر را انتخاب کنید.</div>
            </section>
            <section class="card">
                <div class="sectionhead"><span>۰۲</span>
                    <div>
                        <h2>مشخصات و قیمت</h2>
                        <p>فیلترهای دلخواه را پر کنید؛ بقیه اختیاری‌اند.</p>
                    </div>
                </div>
                <div id="ranges" class="grid"></div>
                <div class="group"><label>تعداد اتاق</label>
                    <div class="chips" id="rooms"></div>
                </div>
                <div class="group"><label>جهت ساختمان</label>
                    <div class="chips" id="direction"></div>
                </div>
                <div class="switches"><label><input type="checkbox" id="parking"> دارای پارکینگ</label><label><input type="checkbox" id="elevator"> دارای آسانسور</label></div>
                <div class="outlier-option"><label><input type="checkbox" id="removeOutliers"> حذف قیمت‌های پرت از میانگین</label>
                    <p>با روش آماری IQR؛ تعداد آگهی‌های حذف‌شده و مرز قیمت نمایش داده می‌شود.</p>
                </div>
            </section><button id="submit" type="submit">محاسبه میانگین قیمت <span>←</span></button>
        </form>
        <section id="result" class="card result" hidden></section>
        <footer>
            <div>
                قیمت‌ها از آگهی‌های دیوار هستند و لزوماً قیمت قطعی معامله نیستند.
            </div>
            <div>
                09145423457
                arian.taghi@gmail.com
            </div>
        </footer>
    </main>
    <script src="app.js" defer></script>
</body>

</html>