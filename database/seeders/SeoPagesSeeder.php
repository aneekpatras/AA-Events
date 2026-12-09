<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Starter copy for the service landing pages and the Lahore area pages.
 * Uses firstOrCreate: re-running this NEVER overwrites text the owner has edited in the control panel.
 * No prices, years, awards or review claims are written into the copy on purpose.
 */
class SeoPagesSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->pages() as $slug => $p) {
            Page::firstOrCreate(['slug' => $slug], $p + ['is_active' => true]);
        }
    }

    private function pages(): array
    {
        return [
            // ------------------------------------------------------------------ service pages
            'coffee-stall-for-wedding-lahore' => [
                'type' => 'landing',
                'title' => 'Coffee Stall for Weddings in Lahore',
                'heading' => 'A live coffee stall for your Lahore wedding',
                'intro' => 'Fresh coffee, karak chai and cold drinks, made in front of your guests with our Nescafe coffee setup.',
                'meta_title' => 'Coffee Stall for Weddings in Lahore | AA Events',
                'meta_description' => 'Book a live coffee bar for your wedding in Lahore. Nescafe coffee, karak chai, iced teas and mocktails, set up beautifully at your indoor or outdoor venue.',
                'content' => <<<'HTML'
<h2>Coffee your guests can watch being made</h2>
<p>Most wedding tables have the same drinks: a jug of juice and a tray of soft drinks. A live coffee stall gives your guests something different to enjoy and talk about. We make each Nescafe cup fresh, so a cappuccino arrives hot and a cold drink arrives properly cold.</p>
<h2>A stall that sits well with your décor</h2>
<p>Weddings are planned down to the last flower, so the stall should not look like an afterthought. We set up in maroon and gold with a clean, tidy counter that suits a marquee, a banquet hall or a private lawn. If you have a colour theme, tell us when you book and we will do our best to fit in.</p>
<h2>More than coffee</h2>
<p>Not everyone drinks coffee, and that is fine. The menu also has karak chai for the elders, iced teas and lemonade for the heat, and a mocktail for those who want something festive. You choose the drinks and the number of cups, and we prepare accordingly.</p>
<h2>One stall or every function</h2>
<p>Many families have a mehndi, a barat and a walima over several days. You can book us for one function or for each of them; just send a booking request for every date. If the events are at different venues, we will plan setup time for each one.</p>
<h2>How it works</h2>
<p>Pick your drinks on the booking page, send your date and venue, and we will message you on WhatsApp to confirm the final price and details. It takes a couple of minutes.</p>
HTML,
                'faqs' => [
                    ['question' => 'Can I book the stall for more than one wedding function?', 'answer' => 'Yes. Send a separate booking request for each date, for example one for the mehndi and one for the walima. Mention in the notes if the venues are different.'],
                    ['question' => 'Do you only serve coffee?', 'answer' => 'No. The menu also includes karak chai, iced teas, juices, lemonade and a mocktail. You can mix any drinks within your order.'],
                    ['question' => 'What do you need from the wedding venue?', 'answer' => 'Usually a small space for the stall and access to power. We confirm the exact details with you on WhatsApp once you book.'],
                    ['question' => 'Is the price on the booking form final?', 'answer' => 'The form shows an estimate. We confirm the final price with you on WhatsApp before anything is fixed.'],
                ],
            ],

            'mehndi-coffee-stall-lahore' => [
                'type' => 'landing',
                'title' => 'Mehndi Coffee Stall in Lahore',
                'heading' => 'A coffee and chai stall for your mehndi night',
                'intro' => 'Warm drinks for a long, loud, joyful evening: coffee, chai and colourful cold drinks.',
                'meta_title' => 'Mehndi Coffee Stall in Lahore | Chai & Mocktails | AA Events',
                'meta_description' => 'A live coffee and chai stall for mehndi nights in Lahore. Hot coffee, karak chai and cold drinks for dancers, elders and everyone in between.',
                'content' => <<<'HTML'
<h2>Made for late, lively evenings</h2>
<p>A mehndi night starts with dholki and music and rarely ends early. By the second hour the dance floor has thirsty guests and the elders want something warm. A drinks stall near the seating area means nobody has to wait for a tray to come around.</p>
<h2>Something for every age</h2>
<p>Cardamom coffee and karak chai are popular with the older relatives, while the younger crowd usually heads for iced tea, lemonade or the mini margarita mocktail. Because everything is made to order, the stall keeps up with a busy night without serving anything lukewarm.</p>
<h2>Colour, but not clutter</h2>
<p>The mehndi stage is the star of the evening, so our stall stays tidy and elegant rather than competing with it. If you are using yellow and green, send us a photo of the theme and we will tell you honestly what will and will not work.</p>
<h2>Good to plan ahead</h2>
<p>Tell us your expected guest count and the time the music is likely to start. That helps us decide when to arrive and how many cups to prepare, so the first rush does not catch anyone out.</p>
HTML,
                'faqs' => [
                    ['question' => 'Can the stall serve at an outdoor or lawn mehndi?', 'answer' => 'Yes, as long as we have a covered or shaded spot and access to power. Tell us about the setup when you book.'],
                    ['question' => 'How many guests can you serve?', 'answer' => 'We plan around the number of cups you order, not a fixed guest limit. Tell us your guest count and we will advise on a sensible amount.'],
                    ['question' => 'Do you serve kids and people who do not drink coffee?', 'answer' => 'Yes. Iced teas, fresh lemonade, mango juice and the mocktail are all caffeine-light or caffeine-free options.'],
                ],
            ],

            'mocktail-stall-for-events-lahore' => [
                'type' => 'landing',
                'title' => 'Mocktail Stall for Events in Lahore',
                'heading' => 'A mocktail and cold drinks stall for events in Lahore',
                'intro' => 'Alcohol-free, refreshing and made fresh: mocktails, iced teas and lemonade for every kind of celebration.',
                'meta_title' => 'Mocktail Stall for Events in Lahore | AA Events',
                'meta_description' => 'Alcohol-free mocktails, iced teas and fresh lemonade served live at your event in Lahore. Ideal for family functions, birthdays and corporate parties.',
                'content' => <<<'HTML'
<h2>Festive, and completely alcohol-free</h2>
<p>A mocktail makes a drink feel like part of the celebration without any awkwardness for the guests or the hosts. Our menu includes a mini margarita mocktail, peach and lychee iced teas, mango juice and fresh lemonade, all served cold.</p>
<h2>Where it works best</h2>
<p>Cold drinks are most welcome at summer weddings, daytime functions, birthdays, baby showers and university or college events. For corporate gatherings they pair well with coffee, so people can choose between a hot and a cold option at the same stall.</p>
<h2>Made fresh, not poured from a bottle</h2>
<p>We prepare drinks when the guest asks for them. That keeps the flavour bright and the ice from melting into a watery glass, which matters in a Lahore summer.</p>
<h2>Mix and match</h2>
<p>You do not have to choose only mocktails. Many hosts pick a few cold drinks and a couple of hot ones, then adjust the cup numbers to match their guests. The booking form shows an estimate as you choose.</p>
HTML,
                'faqs' => [
                    ['question' => 'Are the mocktails really alcohol-free?', 'answer' => 'Yes. Every drink on our menu is alcohol-free.'],
                    ['question' => 'Can I order only cold drinks?', 'answer' => 'Of course. You can choose any mix from the menu, as long as the total reaches the minimum order.'],
                    ['question' => 'Do you serve children\'s events?', 'answer' => 'Yes, birthdays and baby showers are among the events we serve. Lemonade and iced tea are popular choices for younger guests.'],
                ],
            ],

            'chai-karak-stall-for-events-lahore' => [
                'type' => 'landing',
                'title' => 'Chai Karak Stall for Events in Lahore',
                'heading' => 'A karak chai stall for weddings and events in Lahore',
                'intro' => 'Strong, creamy, slow-brewed desi chai, served hot to your guests all evening.',
                'meta_title' => 'Chai Karak Stall for Events in Lahore | AA Events',
                'meta_description' => 'Hot karak chai served live at your wedding or event in Lahore. Strong, creamy desi chai, with coffee and cold drinks available at the same stall.',
                'content' => <<<'HTML'
<h2>The chai people actually ask for</h2>
<p>Ask a Lahore crowd what they want at midnight and the answer is usually chai. Karak chai is brewed strong with milk and spice and served hot, and it is one of the most popular items on our menu.</p>
<h2>Perfect for cooler months</h2>
<p>Winter weddings and late-night functions are where a chai stall earns its place. Guests wrap their hands around a warm cup, stay a little longer and the conversation keeps going.</p>
<h2>Chai and coffee together</h2>
<p>You do not need two separate vendors. The same stall can serve karak chai for the traditionalists, cardamom coffee or a cappuccino for the coffee lovers, and cold drinks for anyone who prefers them.</p>
<h2>Keeping up with a crowd</h2>
<p>Chai is simple to serve but easy to run out of. Tell us how many guests you expect and when the dinner break is, and we will plan the quantity so there is still hot chai when the second wave arrives.</p>
HTML,
                'faqs' => [
                    ['question' => 'Is the chai made fresh at the event?', 'answer' => 'Yes. It is brewed at your venue so that it is served hot and fresh.'],
                    ['question' => 'Can I book a chai-only stall?', 'answer' => 'Yes, as long as your order reaches the minimum number of cups. You can add other drinks any time.'],
                    ['question' => 'Do you serve chai at daytime and corporate events too?', 'answer' => 'Yes. Karak chai is popular at office events, exhibitions and family gatherings as well as weddings.'],
                ],
            ],

            'corporate-event-coffee-stall-lahore' => [
                'type' => 'landing',
                'title' => 'Coffee Stall for Corporate Events in Lahore',
                'heading' => 'A professional coffee stall for corporate events in Lahore',
                'intro' => 'Nescafe coffee, tea and cold drinks for launches, conferences, team days and university events.',
                'meta_title' => 'Corporate Event Coffee Stall in Lahore | AA Events',
                'meta_description' => 'A live Nescafe coffee stall for corporate events, conferences and university events in Lahore. Punctual setup, tidy service and a drinks menu for everyone.',
                'content' => <<<'HTML'
<h2>Good coffee keeps an event moving</h2>
<p>At a conference or product launch, people queue for coffee between sessions and talk while they wait. A live coffee stall turns that gap into a pleasant part of the day instead of a rush for a flask of lukewarm tea.</p>
<h2>Quiet, tidy and on time</h2>
<p>We know a corporate schedule is tight. Tell us the time guests arrive and when the first break is, and we will set up beforehand and keep the area clean while we serve.</p>
<h2>A menu for every taste</h2>
<p>Espresso, long black, cappuccino and café latte for the coffee drinkers, karak chai for those who prefer tea, and iced tea or lemonade for anyone who wants something cold.</p>
<h2>Offices, campuses and exhibitions</h2>
<p>We serve company events, team celebrations, exhibitions and university or college functions across Lahore. For larger orders, bulk discounts are available: message us on WhatsApp and we will talk through what you need.</p>
HTML,
                'faqs' => [
                    ['question' => 'Can you serve at our office?', 'answer' => 'Yes, anywhere in Lahore. Tell us the building and any access rules so we can plan setup.'],
                    ['question' => 'Do you offer discounts for large orders?', 'answer' => 'Yes. Bulk discounts are available for bigger orders. Message us on WhatsApp for custom pricing.'],
                    ['question' => 'How early should we book?', 'answer' => 'As early as you can. Booking at least a couple of weeks ahead is safest, though short-notice requests are welcome on WhatsApp.'],
                ],
            ],

            // ------------------------------------------------------------------ area pages
            'coffee-stall-dha-lahore' => [
                'type' => 'area',
                'title' => 'Coffee Stall in DHA, Lahore',
                'heading' => 'A coffee and drinks stall for events in DHA, Lahore',
                'intro' => 'Live coffee, chai and cold drinks for weddings, parties and corporate events across the DHA phases.',
                'meta_title' => 'Coffee Stall in DHA Lahore | Weddings & Events | AA Events',
                'meta_description' => 'Book a live coffee and drinks stall for your wedding, party or corporate event in DHA Lahore. Nescafe coffee, chai and mocktails at your indoor or outdoor venue.',
                'content' => <<<'HTML'
<h2>Events in DHA are about the details</h2>
<p>DHA hosts some of the city's larger marquees, banquet halls and private lawns, and guests tend to notice the finer touches. A neat live coffee stall gives your event a talking point and gives guests a place to gather between the main courses and the music.</p>
<h2>Planning around the phases</h2>
<p>DHA is spread over several phases, and venues can be quite far from one another. When you book, tell us the phase and the venue name so we can plan travel and setup time properly, especially if the event is in the evening when roads fill up.</p>
<h2>Weddings and company events</h2>
<p>We serve weddings and mehndis in DHA, but also private dinners, birthdays and corporate gatherings. The menu stays the same wherever you are: coffee, karak chai, iced teas, juices and a mocktail.</p>
HTML,
                'faqs' => [
                    ['question' => 'Do you serve all phases of DHA?', 'answer' => 'Yes. Tell us the phase and venue when you book and we will plan around it.'],
                    ['question' => 'Do venues in DHA need any permission for outside stalls?', 'answer' => 'Rules differ from venue to venue. It is worth asking your venue manager, and we are happy to share what we need so you can confirm it.'],
                ],
            ],

            'coffee-stall-gulberg-lahore' => [
                'type' => 'area',
                'title' => 'Coffee Stall in Gulberg, Lahore',
                'heading' => 'A coffee stall for events in Gulberg, Lahore',
                'intro' => 'Nescafe coffee for launches, dinners and celebrations in the heart of the city.',
                'meta_title' => 'Coffee Stall in Gulberg Lahore | Events & Launches | AA Events',
                'meta_description' => 'A live Nescafe coffee stall for corporate events, launches and celebrations in Gulberg, Lahore. Punctual setup and a full coffee, chai and cold drinks menu.',
                'content' => <<<'HTML'
<h2>Right in the middle of the city</h2>
<p>Gulberg is one of Lahore's busiest commercial and social districts, full of offices, boutiques, cafés and event spaces. That makes it a natural home for launches, brand events, gallery openings and smaller private celebrations.</p>
<h2>Beat the traffic</h2>
<p>Because Gulberg is so busy, we plan to arrive well before your guests, outside peak traffic where we can. Share the building or venue details and any loading rules when you book, and we will sort the timing with you.</p>
<h2>Coffee for people who know coffee</h2>
<p>Gulberg guests often have strong views on their coffee. We make Nescafe coffee to order, including cappuccino and café latte, with karak chai and cold drinks for everyone who wants something else.</p>
HTML,
                'faqs' => [
                    ['question' => 'Can you set up inside an office building or gallery?', 'answer' => 'Usually yes. Tell us about access, lifts and power when you book and we will confirm what works.'],
                    ['question' => 'Do you serve small gatherings in Gulberg?', 'answer' => 'Yes, as long as the order reaches the minimum number of cups.'],
                ],
            ],

            'coffee-stall-johar-town-lahore' => [
                'type' => 'area',
                'title' => 'Coffee Stall in Johar Town, Lahore',
                'heading' => 'A coffee and chai stall for events in Johar Town, Lahore',
                'intro' => 'Drinks for family functions, wedding halls and student events in and around Johar Town.',
                'meta_title' => 'Coffee Stall in Johar Town Lahore | AA Events',
                'meta_description' => 'Live coffee, chai and cold drinks for weddings, family functions and university events in Johar Town, Lahore. Bulk discounts available for bigger crowds.',
                'content' => <<<'HTML'
<h2>A neighbourhood that celebrates together</h2>
<p>Johar Town is a large residential area with plenty of wedding halls and community venues, and a lot of family functions happen here every month. A drinks stall suits that atmosphere: relaxed, social and usually lively.</p>
<h2>Student and campus events</h2>
<p>With several universities and colleges nearby, Johar Town also sees plenty of society events, farewells and fests. For bigger student crowds, ask us about bulk discounts when you message us on WhatsApp.</p>
<h2>Big families, big orders</h2>
<p>Weddings here often have a large guest list. Tell us the numbers and the timing of the main meal, and we will help you choose a sensible number of cups so the stall is never short.</p>
HTML,
                'faqs' => [
                    ['question' => 'Do you serve university and college events in Johar Town?', 'answer' => 'Yes. Student societies and departments can book like anyone else, and bulk discounts are available for larger orders.'],
                    ['question' => 'Can you set up inside a wedding hall?', 'answer' => 'Yes. Most halls have space and power. Tell us the hall name when you book.'],
                ],
            ],

            'coffee-stall-bahria-town-lahore' => [
                'type' => 'area',
                'title' => 'Coffee Stall in Bahria Town, Lahore',
                'heading' => 'A coffee stall for weddings and events in Bahria Town, Lahore',
                'intro' => 'Live coffee, chai and mocktails for farmhouse, marquee and community events in Bahria Town.',
                'meta_title' => 'Coffee Stall in Bahria Town Lahore | AA Events',
                'meta_description' => 'A live coffee and drinks stall for weddings, farmhouse parties and events in Bahria Town, Lahore. Tell us your sector and we will plan travel and entry.',
                'content' => <<<'HTML'
<h2>Gated community, so we plan ahead</h2>
<p>Bahria Town is a gated community, and entry for vendors usually needs some preparation. When you book, share your sector, the venue and any gate pass requirements, and we will give you the details you need to arrange entry in advance.</p>
<h2>Farmhouses, marquees and open lawns</h2>
<p>Many celebrations here are held outdoors or in larger marquees. That suits a live stall well, as long as we have some shade or cover and access to power. We will ask about the setup so we can bring what is needed.</p>
<h2>Allow a little extra time</h2>
<p>Because Bahria Town is further from the city centre, we plan extra travel and setup time for events here. That way your stall is ready before the first guest arrives, not after.</p>
HTML,
                'faqs' => [
                    ['question' => 'Do you need a gate pass for Bahria Town?', 'answer' => 'Most gated areas need vendor details at the gate. Send us your sector and venue and we will tell you what to arrange.'],
                    ['question' => 'Can you serve an outdoor farmhouse event?', 'answer' => 'Yes, with some shade or cover and a power source. Tell us about the setup when you book.'],
                ],
            ],

            'coffee-stall-model-town-lahore' => [
                'type' => 'area',
                'title' => 'Coffee Stall in Model Town, Lahore',
                'heading' => 'A coffee stall for garden parties and events in Model Town, Lahore',
                'intro' => 'A small, elegant drinks stall for home functions, lawn gatherings and club events.',
                'meta_title' => 'Coffee Stall in Model Town Lahore | AA Events',
                'meta_description' => 'A live coffee and chai stall for garden parties, home mehndis and family events in Model Town, Lahore. Tell us about parking and access when you book.',
                'content' => <<<'HTML'
<h2>Lawns, gardens and family homes</h2>
<p>Model Town is known for its leafy streets and homes with proper lawns, which makes it a lovely place for garden parties, home mehndis and engagement lunches. A coffee stall under a tree is a nice addition to that kind of gathering.</p>
<h2>Small events are welcome</h2>
<p>You do not need a huge guest list. If your gathering is on the smaller, more personal side, we will help you choose a sensible mix of drinks so nothing goes to waste.</p>
<h2>Tell us about the street</h2>
<p>Some roads and gates in older neighbourhoods are narrow. When you book, mention where we can park and unload and whether there is a short walk to the lawn, so setup goes smoothly.</p>
HTML,
                'faqs' => [
                    ['question' => 'Can you set up in a home garden?', 'answer' => 'Yes. We need a small space on level ground and a power point. We confirm the details on WhatsApp.'],
                    ['question' => 'Is there a minimum number of guests?', 'answer' => 'There is no guest minimum. The minimum is on the number of cups ordered.'],
                ],
            ],

            'coffee-stall-cantt-lahore' => [
                'type' => 'area',
                'title' => 'Coffee Stall in Cantt, Lahore',
                'heading' => 'A coffee and drinks stall for events in Lahore Cantt',
                'intro' => 'Nescafe coffee, chai and cold drinks for clubs, banquet halls and private events in the Cantonment.',
                'meta_title' => 'Coffee Stall in Cantt Lahore | Events & Weddings | AA Events',
                'meta_description' => 'Live coffee and drinks stall for weddings, dinners and corporate events in Cantt, Lahore. Share venue and entry details early and we will plan around them.',
                'content' => <<<'HTML'
<h2>Clubs, halls and formal occasions</h2>
<p>The Cantonment area has a number of clubs, banquet halls and formal venues, and events here often have a more structured feel. A neat live coffee stall fits well with sit-down dinners, receptions and corporate evenings.</p>
<h2>Entry and venue rules</h2>
<p>Some venues in the Cantt have entry checks or house rules for outside vendors. Please tell us the venue name when you book, and ask your venue about any requirement. If they need names or vehicle details from us, we will provide them early.</p>
<h2>Smart and understated</h2>
<p>Our stall is tidy, quiet and unfussy, which tends to suit this kind of venue. Guests can have an espresso or a cup of karak chai after dinner without any noise or mess.</p>
HTML,
                'faqs' => [
                    ['question' => 'Do you serve clubs and halls inside the Cantonment?', 'answer' => 'Yes. Tell us the venue and any entry process and we will plan around it.'],
                    ['question' => 'What if the venue needs details in advance?', 'answer' => 'Send us a message and we will share the names and vehicle information the venue asks for.'],
                ],
            ],

            'coffee-stall-wapda-town-lahore' => [
                'type' => 'area',
                'title' => 'Coffee Stall in Wapda Town, Lahore',
                'heading' => 'A coffee and chai stall for events in Wapda Town, Lahore',
                'intro' => 'Drinks for family functions, birthdays, baby showers and community events in Wapda Town.',
                'meta_title' => 'Coffee Stall in Wapda Town Lahore | AA Events',
                'meta_description' => 'A live coffee, chai and cold drinks stall for family events, birthdays and baby showers in Wapda Town, Lahore. Easy booking and WhatsApp confirmation.',
                'content' => <<<'HTML'
<h2>Family celebrations close to home</h2>
<p>Wapda Town is a residential neighbourhood close to Johar Town, and a lot of its celebrations are family-sized: birthdays, baby showers, engagements and get-togethers at home or in a nearby hall.</p>
<h2>Comfortable for first-time hosts</h2>
<p>If you have never booked a drinks stall before, we will walk you through it. Tell us your guest count and the time of the event, and we will suggest a simple mix of hot and cold drinks.</p>
<h2>Easy to book</h2>
<p>Choose your drinks on the booking page, send your details and we will confirm the final price with you on WhatsApp. We keep the process simple so you can focus on the event.</p>
HTML,
                'faqs' => [
                    ['question' => 'Do you serve small birthday parties and baby showers?', 'answer' => 'Yes, as long as the order reaches the minimum number of cups.'],
                    ['question' => 'How do I confirm my booking?', 'answer' => 'Send the booking form and we will message you on WhatsApp to confirm the final price and details.'],
                ],
            ],
        ];
    }
}
