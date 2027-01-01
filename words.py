# Writes lang/<l>/t.php of Reviews out of one table, so that no language is ever short of a word.
import os
L = ('en', 'ar', 'de', 'es', 'fr', 'ru', 'zh')
W = {
'reviews': ('Reviews', 'التقييمات', 'Bewertungen', 'Opiniones', 'Avis', 'Отзывы', '评价'),
'home': ('What customers say', 'ماذا يقول العملاء', 'Was Kunden sagen', 'Lo que dicen los clientes', 'Ce que disent les clients', 'Что говорят клиенты', '客户怎么说'),
'all': ('All reviews', 'كل التقييمات', 'Alle Bewertungen', 'Todas las opiniones', 'Tous les avis', 'Все отзывы', '全部评价'),
'none': ('Nobody wrote one yet.', 'لم يكتب أحد تقييماً بعد.', 'Noch hat niemand eine geschrieben.', 'Todavía nadie ha escrito.', 'Personne n’en a encore écrit.', 'Пока никто не написал.', '还没有评价。'),
'count': ('Reviews: :count', 'التقييمات: :count', 'Bewertungen: :count', 'Opiniones: :count', 'Avis : :count', 'Отзывов: :count', '评价数：:count'),
'of_five': (':stars of 5 stars', ':stars من 5 نجوم', ':stars von 5 Sternen', ':stars de 5 estrellas', ':stars étoiles sur 5', ':stars из 5 звёзд', ':stars 星（满分 5 星）'),
'honest': ('Only people who paid for a product can write here. Bad opinions are shown too.', 'يكتب هنا فقط من دفع ثمن المنتج. وتظهر الآراء السلبية أيضاً.', 'Hier schreiben nur Leute, die das Produkt bezahlt haben. Schlechte Meinungen stehen auch da.', 'Aquí solo escribe quien pagó el producto. Las malas opiniones también se muestran.', 'Seules les personnes qui ont payé un produit écrivent ici. Les mauvais avis sont montrés aussi.', 'Здесь пишут только те, кто оплатил продукт. Плохие отзывы тоже видны.', '只有付费购买过的客户才能评价，差评同样会显示。'),
'kept_back': ('Not shown because of insults, private data, advertising, something else than the product, or the law: :count.', 'لم يُعرض بسبب إساءة أو بيانات خاصة أو إعلان أو خروج عن الموضوع أو مخالفة القانون: :count.', 'Nicht gezeigt wegen Beleidigung, privater Daten, Werbung, anderem Thema oder Gesetz: :count.', 'No se muestran por insultos, datos privados, publicidad, otro tema o la ley: :count.', 'Non montrés pour insultes, données privées, publicité, hors sujet ou raison légale : :count.', 'Не показано из-за оскорблений, личных данных, рекламы, другой темы или закона: :count.', '因侮辱、隐私、广告、与产品无关或违法而未显示：:count。'),
'product': ('Product', 'المنتج', 'Produkt', 'Producto', 'Produit', 'Продукт', '产品'),
'every': ('All', 'الكل', 'Alle', 'Todas', 'Tous', 'Все', '全部'),
'stars': ('Stars', 'النجوم', 'Sterne', 'Estrellas', 'Étoiles', 'Звёзды', '星级'),
'stars_first': ('Choose one to five stars.', 'اختر من نجمة إلى خمس نجوم.', 'Wähle einen bis fünf Sterne.', 'Elige de una a cinco estrellas.', 'Choisis de une à cinq étoiles.', 'Выберите от одной до пяти звёзд.', '请选择一到五颗星。'),
'write': ('Write a review', 'كتابة تقييم', 'Bewertung schreiben', 'Escribir una opinión', 'Écrire un avis', 'Написать отзыв', '写评价'),
'text': ('How is it?', 'كيف تجده؟', 'Wie ist es?', '¿Qué tal es?', 'Comment est-ce ?', 'Как вам?', '使用感受如何？'),
'name': ('Name that is shown', 'الاسم الظاهر', 'Name, der gezeigt wird', 'Nombre que se muestra', 'Nom affiché', 'Имя, которое видно', '显示的名称'),
'public': ('Everybody can read this, and for how long you had it. You can change or remove it at any time.', 'يمكن للجميع قراءة هذا، ومعرفة مدة استخدامك. ويمكنك تعديله أو إزالته في أي وقت.', 'Das können alle lesen, auch wie lange du es hattest. Du kannst es jederzeit ändern oder entfernen.', 'Todos pueden leerlo, y cuánto tiempo lo tuviste. Puedes cambiarlo o quitarlo cuando quieras.', 'Tout le monde peut le lire, et voir depuis quand tu l’avais. Tu peux le modifier ou le retirer à tout moment.', 'Это могут прочитать все, а также увидеть, как долго вы пользовались. Изменить или убрать можно в любое время.', '所有人都能看到，也能看到您使用了多久。您可以随时修改或删除。'),
'send': ('Send', 'إرسال', 'Senden', 'Enviar', 'Envoyer', 'Отправить', '发送'),
'change': ('Change', 'تعديل', 'Ändern', 'Cambiar', 'Modifier', 'Изменить', '修改'),
'drop': ('Remove', 'إزالة', 'Entfernen', 'Quitar', 'Retirer', 'Убрать', '删除'),
'drop_sure': ('Remove your review?', 'إزالة تقييمك؟', 'Deine Bewertung entfernen?', '¿Quitar tu opinión?', 'Retirer ton avis ?', 'Убрать ваш отзыв?', '删除您的评价？'),
'dropped': ('Removed.', 'تمت الإزالة.', 'Entfernt.', 'Quitada.', 'Retiré.', 'Убрано.', '已删除。'),
'thanks': ('Thank you. Everybody can read it now.', 'شكراً لك. يمكن للجميع قراءته الآن.', 'Danke. Jetzt können es alle lesen.', 'Gracias. Ya lo pueden leer todos.', 'Merci. Tout le monde peut le lire maintenant.', 'Спасибо. Теперь это видят все.', '谢谢，现在所有人都能看到。'),
'waits': ('Thank you. We look at it before it is shown.', 'شكراً لك. سنراجعه قبل عرضه.', 'Danke. Wir sehen es an, bevor es gezeigt wird.', 'Gracias. Lo miramos antes de mostrarlo.', 'Merci. Nous le regardons avant de l’afficher.', 'Спасибо. Мы посмотрим его перед публикацией.', '谢谢，我们查看后会显示。'),
'helpful': ('Helpful', 'مفيد', 'Hilfreich', 'Útil', 'Utile', 'Полезно', '有帮助'),
'helped': ('Helpful for :count', 'أفاد :count', 'Hilfreich für :count', 'Útil para :count', 'Utile pour :count', 'Полезно для :count', '对 :count 人有帮助'),
'had': ('Had it for :time', 'استخدمه لمدة :time', 'Hatte es seit :time', 'Lo tuvo :time', 'L’avait depuis :time', 'Пользовался :time', '已使用 :time'),
'order': ('Order', 'الترتيب', 'Reihenfolge', 'Orden', 'Ordre', 'Порядок', '排序'),
'newest': ('Newest first', 'الأحدث أولاً', 'Neueste zuerst', 'Primero las nuevas', 'Les plus récents d’abord', 'Сначала новые', '最新优先'),
'most_helpful': ('Most helpful first', 'الأكثر إفادة أولاً', 'Hilfreichste zuerst', 'Primero las más útiles', 'Les plus utiles d’abord', 'Сначала полезные', '最有帮助优先'),
'elsewhere': ('Would you say it there too?', 'هل تكتبه هناك أيضاً؟', 'Magst du es dort auch sagen?', '¿Lo dirías también allí?', 'Le dirais-tu aussi là-bas ?', 'Напишете об этом и там?', '愿意也在那里说说吗？'),
'elsewhere_about': ('We ask everybody who wrote here, whatever they said.', 'نسأل كل من كتب هنا، مهما كان رأيه.', 'Wir fragen alle, die hier geschrieben haben, egal was.', 'Se lo pedimos a todos los que escribieron aquí, digan lo que digan.', 'Nous le demandons à tous ceux qui ont écrit ici, quel que soit leur avis.', 'Мы спрашиваем всех, кто написал здесь, что бы они ни сказали.', '我们会询问每一位在此留言的人，无论评价如何。'),
'open': ('Open', 'فتح', 'Öffnen', 'Abrir', 'Ouvrir', 'Открыть', '打开'),
'copy': ('Copy my words', 'نسخ كلامي', 'Meine Worte kopieren', 'Copiar mis palabras', 'Copier mes mots', 'Скопировать мой текст', '复制我的文字'),
'copied': ('Copied', 'تم النسخ', 'Kopiert', 'Copiado', 'Copié', 'Скопировано', '已复制'),
'answer': ('Answer from :shop', 'رد من :shop', 'Antwort von :shop', 'Respuesta de :shop', 'Réponse de :shop', 'Ответ от :shop', ':shop 的回复'),
'ask': ('How is your server?', 'كيف خادمك؟', 'Wie ist dein Server?', '¿Qué tal tu servidor?', 'Comment va ton serveur ?', 'Как ваш сервер?', '您的服务器用得怎么样？'),
'ask_about': ('A few words help others to choose.', 'بضع كلمات تساعد الآخرين على الاختيار.', 'Ein paar Worte helfen anderen beim Aussuchen.', 'Unas palabras ayudan a otros a elegir.', 'Quelques mots aident les autres à choisir.', 'Пара слов поможет другим выбрать.', '几句话就能帮助别人选择。'),
'team': ('You belong to the team of this shop, so you cannot judge it here.', 'أنت من فريق هذا المتجر، لذلك لا يمكنك تقييمه هنا.', 'Du gehörst zum Team dieses Shops und kannst ihn hier nicht bewerten.', 'Eres del equipo de esta tienda, así que no puedes opinar aquí.', 'Tu fais partie de l’équipe de cette boutique, tu ne peux donc pas la noter ici.', 'Вы из команды этого магазина, поэтому не можете оценивать его здесь.', '您是本店团队成员，无法在此评价。'),
'not_yours': ('You can write when you have had this product for a while.', 'يمكنك الكتابة بعد استخدام هذا المنتج لفترة.', 'Du kannst schreiben, wenn du das Produkt eine Weile hast.', 'Podrás escribir cuando lleves un tiempo con el producto.', 'Tu pourras écrire quand tu auras ce produit depuis un moment.', 'Написать можно, когда продукт побудет у вас некоторое время.', '使用此产品一段时间后即可评价。'),
'was_hidden': ('Your review is not shown. Write to us if you do not agree.', 'تقييمك غير معروض. راسلنا إن كنت لا توافق.', 'Deine Bewertung wird nicht gezeigt. Schreib uns, wenn du das anders siehst.', 'Tu opinión no se muestra. Escríbenos si no estás de acuerdo.', 'Ton avis n’est pas affiché. Écris-nous si tu n’es pas d’accord.', 'Ваш отзыв не показан. Напишите нам, если вы не согласны.', '您的评价未显示。如有异议，请联系我们。'),
'no_links': ('Please without links.', 'من دون روابط من فضلك.', 'Bitte ohne Links.', 'Sin enlaces, por favor.', 'Sans liens, s’il te plaît.', 'Пожалуйста, без ссылок.', '请不要包含链接。'),
'no_reason': ('Choose a reason.', 'اختر سبباً.', 'Wähle einen Grund.', 'Elige un motivo.', 'Choisis une raison.', 'Выберите причину.', '请选择原因。'),
}
here = os.path.dirname(os.path.abspath(__file__)) + '/BloxentReviews/lang/'
for at, l in enumerate(L):
    os.makedirs(here + l, exist_ok=True)
    lines = [f"    '{key}' => '{said[at]}'," for key, said in W.items() if len(said) == 7 and "'" not in said[at]]
    assert len(lines) == len(W), (l, [k for k, s in W.items() if len(s) != 7 or "'" in s[at]])
    open(here + l + '/t.php', 'w', encoding='utf8', newline='\n').write("<?php\n\nreturn [\n" + '\n'.join(lines) + "\n];\n")
print(len(W), 'words')
