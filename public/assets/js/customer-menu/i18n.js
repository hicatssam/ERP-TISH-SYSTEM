/* Bilingual public QR menu — no impact on order/cart IDs, prices or payments. */
(() => {
 'use strict';
 const dictionary = {
  "الأكثر طلبا 🔥": "Most popular 🔥",
  "اطلبها مرة ثانية": "Order it again",
  "جديد المنيو": "New on the menu",
  "نزل جديد": "New on the menu",
  "سيئ": "Bad",
  "ضعيف": "Weak",
  "عادي": "Okay",
  "جيد": "Good",
  "ممتاز": "Excellent",
  "ملاحظتك": "Your note",
  "كيف كان طلبك؟": "How was your order?",
  "كيف كان طلبك؟ اضغط وقيّمه": "How was your order? Tap to rate it",
  "ما الذي لم يكن مناسبًا؟": "What went wrong?",
  "شو اللي ما كان مضبوط؟": "What went wrong?",
  "الطعم": "Taste",
  "التأخير": "Late",
  "التغليف": "Packaging",
  "صنف ناقص أو خاطئ": "Missing or wrong item",
  "صنف ناقص أو غلط": "Missing or wrong item",
  "التعامل": "Service",
  "هل ترغب في إضافة ملاحظة؟ (اختياري)": "Anything you want to tell us? (optional)",
  "بدك تحكيلنا شي؟ (اختياري)": "Anything you want to tell us? (optional)",
  "إرسال التقييم": "Send rating",
  "شكرًا! وصل رأيك إلى المدير.": "Thank you! The manager has your feedback.",
  "شكرًا! رأيك وصل للمدير.": "Thank you! The manager has your feedback.",
  "نعتذر عمّا حدث. وصل رأيك إلى المدير وسنعمل على إصلاحه.": "Sorry it was not right. The manager has your feedback.",
  "آسفين إنه ما كان مضبوط. رأيك وصل للمدير وراح نصلّحه.": "Sorry it was not right. The manager has your feedback.",
  "تعذر إرسال التقييم. جرّب مرة ثانية.": "Could not send your rating. Please try again.",
  "أصناف أضفناها قبل أيام": "Added in the last few days",
  "الأكثر طلبًا 🔥": "Most popular 🔥",
  "الأكثر طلبًا": "Most popular",
  "الأكثر طلبا": "Most popular",
  "بنك فلسطين": "Bank of Palestine",
/* TISH-I18N-MISSING-KEYS-V1 */
  "أرفق إشعار التحويل.": "Attach the transfer receipt.",
  "الخروج من وضع الطاولة": "Leave table mode",
  "+ إضافة ملاحظة للطلب (اختياري)": "+ Add a note to your order (optional)",
  "أي تنبيه للتجهيز أو التسليم...": "Anything we should know about preparing or handing over your order...",
  "طريقة إثبات التحويل": "Transfer evidence",
  "إرفاق إشعار التحويل": "Upload transfer receipt",
  "أكتب اسم المحوّل": "Enter the sender's name",
  "اسم صاحب الحساب المحوّل منه": "Sender's account name",
  "الوجبة خارج وقت الطلب": "This meal is outside its ordering hours",
  "الطاولة محددة تلقائياً:": "Your table is set automatically:",
  "رقم الموبايل": "Mobile number",
  "سيتم التحقق من وصول الحوالة قبل اعتماد الدفع.": "Our team will verify the transfer before confirming payment.",
  "السلة فارغة. أضف الأصناف قبل إرسال الطلب.": "Your cart is empty. Add items before placing the order.",
  "انتهى وقت إحدى الوجبات. لا تحوّل المبلغ الآن. عد إلى السلة واحذف الصنف غير المتاح.": "One of your meals is no longer available. Do not transfer now. Go back to the cart and remove it.",
  "انتهى وقت إحدى الوجبات. لا تحوّل المبلغ الآن. راجع السلة قبل المتابعة.": "One of your meals is no longer available. Do not transfer now. Review your cart first.",
  "اختر حساب الدفع أو التحويل قبل تأكيد الطلب.": "Choose the account you are paying to.",
  "تعذر التأكد من وصول الطلب. لا تعِد التحويل. أعد المحاولة بنفس السلة والصفحة للتحقق من الطلب.": "We could not confirm that your order arrived. Do not transfer again. Try again from this same page to check it.",
  "تعذر إتمام الطلب. يرجى مراجعة اختياراتك والمحاولة مرة أخرى.": "We could not place the order. Please check your choices and try again.",
  "تعذر التأكد من نتيجة الطلب. لا تعِد التحويل. أعد المحاولة بنفس الصفحة.": "We could not confirm the result. Do not transfer again. Try again from this same page.",
  "تعذر فتح رابط تتبع الطلب. لا تعِد التحويل وتواصل مع المطعم.": "We could not open the tracking page. Do not transfer again, and contact the restaurant.",
  "تعذر إرسال الطلب. لا تعِد التحويل قبل التأكد من حالة الطلب.": "We could not send the order. Do not transfer again before checking its status.",
  "تم استلام طلبك بنجاح:": "We received your order:",
  "راجع الحقول المحددة بالأحمر.": "Please check the fields marked in red.",
  "اكتب اسمك.": "Enter your name.",
  "اكتب رقم جوال صحيحاً.": "Enter a valid mobile number.",
  "امسح رمز QR الموجود على طاولتك.": "Scan the QR code on your table.",
  "اكتب نوع السيارة.": "Enter the car type.",
  "اكتب لون السيارة.": "Enter the car color.",
  "اكتب مكان الوقوف.": "Enter the parking spot.",
  "أرفق صورة الإشعار، أو اختر «أكتب اسم المحوّل».": "Upload the receipt, or choose “Enter the sender's name”.",
  "أدخل اسم صاحب الحساب المحوّل منه.": "Enter the sender's account name.",
  "اسمك ورقمك محفوظان على هذا الجهاز.": "Your name and number are saved on this device.",
  "مسح": "Clear",
  "منتجات السلة": "Cart items",
  "السلة فارغة": "Your cart is empty",
  "تصفح المنيو": "Browse menu",
  "اختر صنفك المفضل": "Choose your favorite item",
  "بيانات الطلب": "Order details",
  "تعديل السلة": "Edit cart",
  "المتابعة إلى الدفع": "Continue to payment",
  "اختر طريقة واحدة لتظهر لك خطوات الدفع.": "Choose one way to pay and the steps will show here.",
  "تدفع نقداً عند استلام الطلب.": "You pay in cash when you collect the order.",
  "افتح تطبيق {name} وحوّل {amount} إلى هذا الحساب": "Open {name} and send {amount} to this account",
  "افتح تطبيق البنك وحوّل {amount} إلى هذا الحساب": "Open your bank app and send {amount} to this account",
  "بعد التحويل، ارجع إلى هنا وأكّده بإحدى الطريقتين": "After the transfer, come back here and confirm it in one of two ways",
  "اضغط «تأكيد وإرسال الطلب»": "Press “Confirm and place order”",
  "نتحقق من وصول المبلغ، ثم نبدأ التجهيز.": "We check that the money arrived, then start on your order.",
  "أرفق صورة الإشعار": "Upload the receipt",
  "اضغط هنا لاختيار صورة الإشعار": "Tap here and choose the receipt picture",
  "المطلوب الآن:": "Next:",
  "كل شيء جاهز. أرسل طلبك.": "All set. Place your order.",
  "وصلنا طلبك وبيانات التحويل. نتحقق من وصول المبلغ، ثم نبدأ التجهيز. لا تحوّل مرة أخرى.": "We have your order and transfer details. We check that the money arrived, then start on it. Do not send the money again.",
  "لديك صورة للإشعار؟ أرفقها هنا (اختياري)": "Have a receipt picture? Attach it here (optional)",
  "وصلنا اسم المحوّل، ولا يلزمك شيء آخر.": "We have the sender's name. Nothing more is needed.",
  "قد تُضاف رسوم توصيل حسب نوع الطلب.": "Delivery fees may apply depending on your order type.",
  "تظهر بعد اختيار طريقة الاستلام في الخطوة التالية.": "They will appear after you choose a service method.",
  "ملخص سلة الطلب": "Cart summary",
  "صنف في سلة الطلب": "Item in cart",
  "تقليل كمية": "Decrease quantity of",
  "زيادة كمية": "Increase quantity of",
  "اختر حساب الدفع أو التحويل": "Select a payment or transfer account",
  "السعر": "Price",
  "اختيارات مميزة من المنيو": "Featured selections from our menu",
  "الرئيسية": "Home",
  "المنيو": "Menu",
  "السلة": "Cart",
  "المفضلة": "Favorites",
  "طلباتي": "My orders",
  "سلتك": "Your cart",
  "عرض السلة": "View cart",
  "تغيير الفرع": "Change branch",
  "ثبّت المنيو": "Pin menu",
  "رجوع": "Back",
  "كل الأصناف": "All products",
  "الكل": "All",
  "التصنيفات": "Categories",
  "عرض الكل": "See all",
  "اختر ما ترغب به": "Choose what you like",
  "اختر اللي على بالك": "Choose what you like",
  "اختيارات اليوم": "Today's picks",
  "أهلاً بك": "Welcome",
  "تجربة ألذ تبدأ من هنا": "A delicious experience starts here",
  "ابدأ الطلب": "Start ordering",
  "ماذا ترغب أن تأكل اليوم؟": "What would you like today?",
  "شو بتحب تأكل اليوم؟": "What would you like today?",
  "مخبوزات وأصناف مميزة من المنيو": "Featured treats from our menu",
  "كل ما تحبه في مكان واحد": "All your favorites in one place",
  "كل اللي بتحبه بمكان واحد": "All your favorites in one place",
  "المنيو كامل": "Full menu",
  "المنيو الكامل": "Full menu",
  "الأكثر طلباً": "Most popular",
  "الأكثر طلباً 🔥": "Most popular 🔥",
  "مذاق استثنائي": "Exceptional taste",
  "مذاق يستحق أن تعود إليه": "A taste worth coming back for",
  "اطلب الآن": "Order now",
  "فلترة الأصناف": "Filter products",
  "تصفية الأصناف": "Filter products",
  "عرض النتائج": "Show results",
  "إعادة ضبط": "Reset",
  "نطاق السعر": "Price range",
  "الترتيب": "Sort by",
  "الافتراضي": "Default",
  "السعر: من الأقل": "Price: low to high",
  "السعر: من الأعلى": "Price: high to low",
  "أقل من 20": "Under 20",
  "أكثر من 50": "Over 50",
  "ابحث عن صنفك المفضل...": "Search your favorite items...",
  "العروض الحالية": "Current offers",
  "الصنف السابق": "Previous item",
  "الصنف التالي": "Next item",
  "صفحات الأصناف المميزة": "Featured items",
  "محضّر بعناية لك": "Made with care",
  "محضّر بعناية إلك": "Made with care",
  "متوفر": "Available",
  "غير متوفر": "Unavailable",
  "غير متوفر حالياً": "Currently unavailable",
  "اختر الخيارات": "Choose options",
  "إضافة": "Add",
  "إضافة للسلة": "Add to cart",
  "إضافة للمفضلة": "Add to favorites",
  "أضف للمفضلة": "Add to favorites",
  "إزالة من المفضلة": "Remove from favorites",
  "قد يعجبك أيضًا": "You may also like",
  "الحجم / النوع": "Size / type",
  "مطلوب": "Required",
  "اختيار مطلوب": "Selection required",
  "اختياري": "Optional",
  "اختر الحجم/النوع أولاً.": "Choose a size or type first.",
  "اختر الحجم/المتغير أولاً": "Choose a size or variant first",
  "تمت الإضافة للسلة": "Added to cart",
  "تمت الإضافة": "Added",
  "إضافة المزيد للسلة": "Add more to cart",
  "لا يوجد وصف إضافي لهذا الصنف.": "No additional description for this item.",
  "لا توجد أصناف في المفضلة.": "No favorites yet.",
  "تصفّح المنيو": "Browse menu",
  "لا توجد أصناف مطابقة.": "No matching products.",
  "لا توجد أصناف مطابقة لبحثك.": "No products match your search.",
  "امسح البحث واعرض كل الأصناف": "Clear search and show all items",
  "يناسب وجبتك": "Goes with your meal",
  "لا توجد أصناف مميزة متاحة حالياً.": "No featured items available.",
  "سلة الطلب": "Your cart",
  "عدد الأصناف": "Items",
  "الإجمالي": "Total",
  "السلة فارغة.": "Your cart is empty.",
  "إتمام الطلب": "Checkout",
  "قد تُضاف رسوم توصيل حسب نوع الطلب — تظهر بعد اختيار طريقة الاستلام بالخطوة التالية.": "Delivery fees may apply depending on your order type. You will see them at checkout.",
  "الاسم": "Name",
  "رقم الجوال": "Mobile number",
  "نوع الطلب": "Order type",
  "الطاولة": "Table",
  "متاحة": "Available",
  "مشغولة": "Occupied",
  "لا توجد طاولات مفعّلة لهذا الفرع.": "No tables are currently available at this branch.",
  "عنوان التوصيل": "Delivery address",
  "تم تأكيد دفع الطلب.": "Your order payment has been confirmed.",
  "ملاحظات الطلب": "Order notes",
  "الفرع الرئيسي": "Main Branch",
  "TISH — الفرع الرئيسي": "TISH — Main Branch",
  "TISH - الفرع الرئيسي": "TISH - Main Branch",
  "TISH – الفرع الرئيسي": "TISH – Main Branch",
  "في انتظار الدفع": "Awaiting payment",
  "بانتظار الدفع": "Awaiting payment",
  "لم يتم تأكيد الدفع بعد.": "Payment has not been confirmed yet.",
  "تم تأكيد الدفع": "Payment confirmed",
  "تم الدفع": "Paid",
  "مدفوع": "Paid",
  "مدفوع جزئيًا": "Partially paid",
  "مدفوع جزئياً": "Partially paid",
  "تم الدفع جزئيًا": "Partially paid",
  "تم رفض الدفع": "Payment rejected",
  "تم رفض إثبات الدفع": "Payment proof rejected",
  "إثبات الدفع مرفوض": "Payment proof rejected",
  "فشل الدفع": "Payment failed",
  "تم استرداد المبلغ": "Refunded",
  "مسترد": "Refunded",
  "مسترد جزئيًا": "Partially refunded",
  "الدفع عند الاستلام": "Pay on pickup",
  "وصلنا طلبك!": "We received your order!",
  "وصلنا طلبك": "We received your order",
  "متابعة طلبي": "Track my order",
  "إغلاق": "Close",
  "طلب": "Order",
  "جاري تحضير طلبك": "Your order is being prepared",
  "طلبك جاهز!": "Your order is ready!",
  "فعّل التنبيهات لتسمع صوتًا عند تغيّر حالة الطلب.": "Enable alerts to hear a sound when your order status changes.",
  "ستصلك التنبيهات أثناء فتح صفحة الطلب.": "You will receive alerts while this order page is open.",
  "الوقت التقديري المتبقي: {time}": "Estimated time remaining: {time}",
  "بعض الأصناف ما زالت بانتظار التحضير": "Some items are still waiting to be prepared",
  "بانتظار تحديث وقت التحضير من المطعم": "Waiting for a preparation update from the restaurant",
  "انتهى الوقت التقديري، ننتظر تحديث المطبخ": "Estimated time elapsed. Waiting for a kitchen update.",
  "الوقت التقديري: حوالي {minutes} دقيقة (غير مضمون)": "Estimated time: about {minutes} minutes (not guaranteed)",
  "🔔 إشعارات الطلب مفعّلة": "🔔 Order notifications enabled",
  "🔔 تفعيل صوت وإشعارات الطلب": "🔔 Enable order sounds and notifications",
  "متابعة الطلب": "Track order",
  "يتم تحديث حالة الدفع تلقائيًا.": "Payment status updates automatically.",
  "إيقاف إشعارات الخلفية لهذا الطلب": "Disable background notifications for this order",
  "الصوت وإشعارات الخلفية مفعّلان على هذا الجهاز.": "Sound and background notifications are enabled on this device.",
  "الصوت مفعّل. إشعارات الخلفية تحتاج إعدادًا إضافيًا.": "Sound is enabled. Background notifications require additional setup.",
  "الصوت مفعّل. إشعارات الجهاز تحتاج إذن المتصفح.": "Sound is enabled. Device notifications require browser permission.",
  "الدفع عند الاستلام — لم يتم تحصيل المبلغ بعد.": "Pay on pickup — payment has not yet been collected.",
  "الحالة غير متاحة": "Status unavailable",
  "يرجى التواصل مع المطعم لتأكيد حالة الدفع.": "Please contact the restaurant to verify payment status.",
  "الوقت التقديري المتبقي": "Estimated time remaining",
  "حالة الدفع": "Payment status",
  "بانتظار التحقق": "Pending verification",
  "بانتظار التأكيد": "Awaiting confirmation",
  "إثبات الدفع قيد المراجعة لدى المطعم.": "Your payment proof is being reviewed by the restaurant.",
  "تفعيل صوت إشعارات الطلب": "Enable order notification sounds",
  "تفعيل إشعارات الطلب": "Enable order notifications",
  "عرض التفاصيل": "View details",
  "الكمية": "Quantity",
  "جاري تحضير الطلب": "Preparing your order",
  "المبلغ الإجمالي": "Total amount",
  "نوع السيارة": "Car type",
  "لون السيارة": "Car color",
  "مكان الوقوف": "Parking location",
  "مثال: Toyota Corolla": "Example: Toyota Corolla",
  "مثال: أسود": "Example: Black",
  "مثال: موقف 3": "Example: Parking spot 3",
  "بيانات السيارة": "Vehicle details",
  "طاولتك محددة تلقائيًا من QR": "Your table is automatically selected via QR",
  "الطلب من الطاولة يتطلب مسح QR": "Scan the table QR code to order",
  "يجب مسح QR الخاص بالطاولة لإتمام الطلب.": "Scan your table QR code to place an order.",
  "الطاولة لا تطابق رمز QR.": "The table does not match the QR code.",
  "رمز QR للطاولة غير صالح.": "Invalid table QR code.",
  "رمز الطاولة غير صالح أو تم إلغاؤه.": "This table QR code is invalid or has been revoked.",
  "طريقة الدفع": "Payment method",
  "جاري تحميل طرق الدفع...": "Loading payment methods...",
  "رقم مرجع العملية (اختياري)": "Transaction reference (optional)",
  "مثال: TX123456": "Example: TX123456",
  "إرفاق إشعار إثبات الدفع (صورة أو PDF)": "Attach payment proof (image or PDF)",
  "تأكيد وإرسال الطلب": "Confirm and place order",
  "الحساب": "Account",
  "اختر الحساب": "Select account",
  "البنك / الجهة": "Bank / provider",
  "اسم صاحب الحساب": "Account holder",
  "رقم الحساب": "Account number",
  "رقم المحفظة": "Wallet number",
  "تعليمات التحويل": "Transfer instructions",
  "اختر طاولة متاحة لطلب داخل المطعم.": "Choose an available table for dine-in.",
  "أدخل عنوان التوصيل.": "Please enter your delivery address.",
  "اختر طريقة الدفع قبل تأكيد الطلب.": "Select a payment method before placing your order.",
  "حجم إثبات الدفع يجب ألا يتجاوز 5 ميجابايت.": "Payment proof must not exceed 5 MB.",
  "جاري إرسال الطلب...": "Placing your order...",
  "انتهت صلاحية الصفحة. حدّث الصفحة وحاول مرة أخرى.": "Your session expired. Refresh and try again.",
  "تعذر إرسال الطلب. حاول مرة أخرى.": "Couldn't place your order. Please try again.",
  "تم استلام طلبك بنجاح": "Your order was received successfully",
  "تم استلام الطلب": "Order received",
  "تم تأكيد الطلب": "Order confirmed",
  "قيد التحضير": "Preparing",
  "الطلب جاهز": "Order ready",
  "تم التسليم": "Delivered",
  "تم إلغاء الطلب": "Order cancelled",
  "جاري تحديث الحالة": "Updating status",
  "طلباتك": "Your orders",
  "الطلبات التي أنشأتها من هذا الجهاز.": "Orders placed from this device.",
  "اضغط لعرض التفاصيل وتتبع الحالة": "Tap for details and live tracking",
  "لا توجد طلبات بعد": "No orders yet",
  "بعد إرسال أول طلب سيظهر هنا تلقائيًا.": "Your first order will appear here after checkout.",
  "ابدأ طلبًا جديدًا": "Start an order",
  "تم تحديث الطلب": "Order updated",
  "تتبع": "Track",
  "الموقع": "Website",
  "تحميل التطبيق": "Install app",
  "تفاصيل الطلب": "Order details",
  "مراحل الطلب": "Order progress",
  "تم الاستلام": "Received",
  "تم التأكيد": "Confirmed",
  "جاهز": "Ready",
  "ملخص الطلب": "Order summary",
  "التحديث تلقائيًا": "Updates automatically",
  "الكمية:": "Quantity:",
  "طلب جديد": "New order",
  "كل طلباتي": "All my orders",
  "عرض الفاتورة": "View invoice",
  "جاري تجهيز طلبك": "Your order is being prepared",
  "تم إكمال الطلب": "Order completed",
  "طلبك جاهز": "Your order is ready",
  "طلبك جاهز 🎉": "Your order is ready 🎉",
  "طلبك جاهز الآن للاستلام.": "Your order is ready for pickup.",
  "إثبات الدفع قيد المراجعة — سنحدّث الحالة فور اعتماد العملية.": "Your payment proof is being reviewed.",
  "تعذر تحديث الحالة مؤقتًا": "Unable to refresh order status right now",
  "من أي فرع تريد أن تطلب؟": "Which branch would you like?",
  "من أي فرع بدك تطلب؟": "Which branch would you like?",
  "اختر الفرع المناسب لك، ثم تصفّح المنيو وابدأ طلبك.": "Choose a branch to browse the menu and place your order.",
  "اختر الفرع المناسب إلك، وبعدها تصفّح المنيو وابدأ طلبك.": "Choose a branch to browse the menu and place your order.",
  "ابحث عن فرع أو منطقة": "Search branch or area",
  "لا يوجد فرع مطابق للبحث.": "No matching branch found.",
  "لا توجد فروع متاحة حاليًا. حاول مجدداً لاحقًا.": "No branches are available right now. Please try again later.",
  "حذف": "Remove",
  "إضافة المزيد": "Add more",
  "رقم الطلب": "Order number",
  "تعذر تحميل طرق الدفع": "Could not load payment methods",
  "لا توجد طرق دفع مفعلة.": "No payment methods are available.",
  "اختر طريقة الاستلام": "Choose service type",
  "داخل المطعم": "Dine-in",
  "سفري": "Takeaway",
  "توصيل": "Delivery",
  "قطعة واحدة": "1 item",
  "قطعتان": "2 items",
  "صنف": "item",
  "أصناف": "items",
  "العرض": "Offer",
  "كل ما تحبه": "Everything you love",
  "كل اللي بتحبه": "Everything you love",
  "للتوصيل": "For delivery",
  "للسفري": "Takeaway",
  "لحجز الطاولة": "Reserve a table",
  "اختر فرعك": "Choose your branch",
  "العودة": "Back",
  "طلباتي ←": "My orders ←",
  "التنقل": "Navigation",
  "اختر صنفك المفضل واطلبه مباشرة من المنيو.": "Pick your favorite treat and order from the menu.",
  "اختار صنفك المفضل واطلبه مباشرة من المنيو.": "Pick your favorite treat and order from the menu.",
  "صنف متاح": "item available",
  "عرض": "View",
  "عرض {name}": "View {name}",
  "صنف": "Item",
  "حساب": "Account",
  "استلام من الباب": "Curbside pickup",
  "طلب مطعم": "Restaurant order",
  "بطاقة": "Card",
  "نقداً": "Cash",
  "نقدي": "Cash",
  "نقد": "Cash",
  "تحويل بنكي": "Bank transfer",
  "محفظة إلكترونية": "Electronic wallet",
  "تعذر تحميل طرق الدفع. حدّث الصفحة أو راجع إعدادات الفرع.": "Unable to load payment methods. Refresh the page or contact the branch.",
  "حجم إثبات الدفع أكبر من المسموح على السيرفر. جرّب ملفاً أصغر.": "Payment proof exceeds the server limit. Try a smaller file.",
  "تعذر قراءة نتيجة الطلب. أعد المحاولة بنفس الصفحة.": "Could not read the order confirmation. Please retry from this page.",
  "الوقت المتوقع لتجهيز طلبك: حوالي {minutes} دقيقة": "Estimated preparation time: about {minutes} minutes",
  "رسالة من الفرع: {message}": "Message from the branch: {message}",
  "طلب #{number}": "Order #{number}",
  "اختر من {min} إلى {max}": "Choose {min} to {max}",
  "اختر حتى {max}": "Choose up to {max}",
  "مجموعة \"{name}\" تتطلب اختيار {min} على الأقل.": "Choose at least {min} option(s) in \"{name}\".",
  "مجموعة \"{name}\" تسمح بحد أقصى {max}.": "Choose no more than {max} option(s) in \"{name}\".",
  "تم إلغاء الطلب. تواصل مع الفرع إذا احتجت للمساعدة.": "Your order was cancelled. Contact the branch if you need help.",
  "تم تسليم طلبك. شكراً لاختيارك لنا.": "Your order was delivered. Thank you for choosing us.",
  "طلبك جاهز الآن للاستلام. نتمنى لك وجبة شهية!": "Your order is ready for pickup. Enjoy!",
  "تم استلام طلبك وبدأنا بمراجعته.": "We received your order and are reviewing it.",
  "تم قبول طلبك ويجري تحضيره.": "Your order is confirmed and being prepared.",
  "طلبك قيد التحضير الآن.": "Your order is now being prepared.",
  "تم استلام الطلب.": "Order received.",
  "تم استلام طلبك": "Your order was received",
  "تم قبول الطلب": "Order confirmed",
  "طلبك قيد التحضير": "Your order is being prepared",
  "فريقنا يجهز طلبك الآن.": "Our team is preparing your order now.",
  "تم قبول طلبك وسيدخل التحضير الآن.": "Your order was accepted and will be prepared shortly.",
  "وصل طلبك للفرع وهو بانتظار القبول.": "Your order has reached the branch and is awaiting confirmation.",
  "اطلب أسرع من تطبيق": "Order faster with the app",
  "اختار صنفك المفضل واطلبه مباشرة من المنيو.": "Choose your favorite item and order from the menu."


};
 const allowed = ['ar','en'];
 const cookieName = 'dahab_menu_lang';
 const isEnglish = document.documentElement.lang === 'en';
 const language = isEnglish ? 'en' : 'ar';
 const translate = (value) => {
   const input = String(value ?? '');
   if (language !== 'en') return input;
   const trimmed = input.trim();
   if (!trimmed) return input;
   let translated = dictionary[trimmed];
    if (!translated && /[:：]$/.test(trimmed)) {
      const base = trimmed.slice(0, -1).trim();
      if (dictionary[base]) translated = dictionary[base] + ':';
    }
   if (!translated) {
     const count = trimmed.match(/^(\d+)\s+(?:أصناف|صنفاً|صنف متاح|صنف|قطع|قطعة)$/);
     if (count) translated = count[1] + (count[1] === '1' ? ' item' : ' items');
   }
   if (!translated) {
     const price = trimmed.match(/^أقل من (\d+)(.*)$/);
     if (price) translated = 'Under ' + price[1] + price[2];
   }
   if (!translated) return input;
   return input.replace(trimmed, translated);
 };
 const format = (key, values = {}) => {
   const template = translate(key);
   return template.replace(/\{([a-zA-Z_]+)\}/g, (match, name) =>
     Object.prototype.hasOwnProperty.call(values, name) ? String(values[name]) : match);
 };
 // Arabic counts change with the number: صنف واحد، صنفان، 6 أصناف، 32 صنفاً، 100 صنف.
 const itemCount = (count) => {
   const rest = count % 100;
   if (isEnglish) return count + (count === 1 ? ' item' : ' items');
   if (count === 1) return 'صنف واحد';
   if (count === 2) return 'صنفان';
   return count + (rest >= 3 && rest <= 10 ? ' أصناف' : (rest >= 11 ? ' صنفاً' : ' صنف'));
 };
 window.CustomerMenuI18n = {lang:language, isEnglish, t:translate, format, itemCount, dictionary};
 function updateText(root) {
   if (language !== 'en' || !root || !document.createTreeWalker) return;
   const visitor = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
   let item;
   while ((item = visitor.nextNode())) {
     const parent = item.parentElement;
     if (!parent || ['SCRIPT','STYLE','NOSCRIPT','TEXTAREA'].includes(parent.tagName)) continue;
     const next = translate(item.nodeValue);
     if (next !== item.nodeValue) item.nodeValue = next;
   }
   if (root.querySelectorAll) {
     const elements = [root, ...root.querySelectorAll('[placeholder],[aria-label],[title]')];
     for (const el of elements) {
       if (!el.getAttribute) continue;
       for (const name of ['placeholder','aria-label','title']) {
         if (el.hasAttribute(name)) {
           const original = el.getAttribute(name);
           const value = translate(original);
           if (value !== original) el.setAttribute(name,value);
         }
       }
     }
   }
 }
 function applyLocale() {
   document.documentElement.lang = language;
   document.documentElement.dir = language === 'en' ? 'ltr' : 'rtl';
   document.cookie = cookieName + '=' + language + '; Path=/; Max-Age=31536000; SameSite=Lax';
   if (language === 'en') {
     document.title = document.title.replace(/^(المنيو|المفضلة|اختر فرعك|سلة الطلب|إتمام الطلب|طلباتي)\s*([-—])/, (_,key,sep) => translate(key) + ' ' + sep);
     document.title = document.title.replace(/^تتبع\s+/, 'Track ');
     updateText(document.body);
   }
   const host = document.querySelector('[data-cm-language-host]')
     || document.querySelector('body.reference-home .tish-drive-hero-actions')
     || document.querySelector('.reference-actions,.page-head,.branch-brand') || document.body;
   const button = document.createElement('button');
   button.type = 'button';
   button.className = 'cm-language-switch';
   button.dataset.menuLanguageToggle = 'true';
   button.setAttribute('aria-label', language === 'en' ? 'Switch to Arabic' : 'Switch to English');
   button.setAttribute('title', language === 'en' ? 'Switch to Arabic' : 'Switch to English');
   button.textContent = language === 'en' ? 'العربية' : 'English';
   if (host === document.body) button.classList.add('cm-language-floating');
   host.appendChild(button);
   button.addEventListener('click', () => {
     const next = language === 'en' ? 'ar' : 'en';
     document.cookie = cookieName + '=' + next + '; Path=/; Max-Age=31536000; SameSite=Lax';
     const url = new URL(window.location.href);
     url.searchParams.set('lang',next);
     window.location.assign(url.toString());
   });
   if (language === 'en' && typeof MutationObserver !== 'undefined') {
     let pending = false;
     const observer = new MutationObserver(() => {
       if (pending) return;
       pending = true;
       requestAnimationFrame(() => {
         pending = false;
         updateText(document.body);
       });
     });
     observer.observe(document.body, {subtree:true,childList:true,characterData:true});
   }
 }
 if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',applyLocale,{once:true});
 else applyLocale();
})();