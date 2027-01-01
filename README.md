# Reviews for Paymenter

What people who paid say about your products, with your answers. By Bloxent, part of Zrzur.

<!-- cover -->
![Reviews for Paymenter: only from people who paid](art/cover.png)
<!-- /cover -->

- **Only real customers.** Somebody can write when they paid for a product and had it for some days. Your own team cannot.
- **One for each product**, one to five stars, with or without words. People can change or remove theirs at any time.
- **Under every product**, on the start page if you like, and all together on a page of their own with filters.
- **Was it helpful?** Everybody with an account can say so once, and the page can show the most helpful first. Nobody can vote for their own.
- **For how long they had it** stands beside each review, counted from the day they bought.
- **Other places to write**, such as Trustpilot or Google: up to four links, shown to everybody who wrote here, with a button that copies their words. People with one star see them too, because asking only happy customers breaks the rules of these places.
- **Your answer** stands under a review for everybody.
- **Honest.** The newest stand first, whatever their stars. You can keep one back only for a reason (insults, private data, advertising, something else than the product, the law), and the page says how many were kept back.
- Your dashboard asks people whose product has no review yet. No letters are sent. If you want one, [Rules](https://github.com/bloxent/paymenter-rules) can write it some days after a purchase.
- Stars for search engines, seven languages, and it looks like your theme. With Bloxent Roost it takes every design.

<!-- pictures -->
## In pictures

### What customers say

Only people who paid can write. Bad opinions are shown too.

![The reviews of a shop](art/page.webp)

### Write, and say it elsewhere too

Everybody who wrote sees the links to other places, whatever they said.

![The page for writing a review](art/write.webp)

### Answer them

An answer stands below the review. Hiding one asks for a reason.

![The list of reviews](art/admin.webp)

### In Arabic and on a phone

<img src="art/arabic.webp" width="66%" alt="The same page in Arabic, from right to left"> <img src="art/phone.webp" width="26%" alt="The same page on a phone">

<!-- /pictures -->

## Put it in

<!-- way -->
The short way is one press on our page [Bloxent](https://github.com/bloxent/paymenter-bloxent), or `blx shop install reviews` on the command line. By hand:
<!-- /way -->

1. Upload the file under *Extensions*, or unpack it into `extensions/Others/BloxentReviews`.
2. Turn on **Reviews** and look through the settings.
3. In the admin menu under *Reviews* you answer, and look at those that wait.

Tried with Paymenter 1.6.3.

## Good to know

- Links are not taken, so nobody advertises here.
- When somebody changes their words, your old answer goes, because it was an answer to something else.
- A review that is not shown can neither be changed nor written anew by its writer. The page tells them to write to you.
- When a customer is deleted, the review stays under the name they chose. With Bloxent Guard it goes together with the account.
- Whether a search engine shows the stars is its own decision.

## Test it

`tests/run.sh <container>` runs all checks in a local Paymenter and undoes everything. Never on a shop with customers.
