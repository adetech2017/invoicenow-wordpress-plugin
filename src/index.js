/**
 * External dependencies
 */
import { addFilter } from '@wordpress/hooks';
import { __ } from '@wordpress/i18n';
import { Dropdown } from '@wordpress/components';
import * as Woo from '@woocommerce/components';
import { Fragment } from '@wordpress/element';

/**
 * Internal dependencies
 */
import './index.scss';

const MyExamplePage = () => (
	<Fragment>
		<Woo.Section component="article">
			<Woo.SectionHeader
				title={__('Search', 'invoicenow-wordpress-plugin')}
			/>
			<Woo.Search
				type="products"
				placeholder="Search for something"
				selected={[]}
				onChange={(items) => setInlineSelect(items)}
				inlineTags
			/>
		</Woo.Section>

		<Woo.Section component="article">
			<Woo.SectionHeader
				title={__('Dropdown', 'invoicenow-wordpress-plugin')}
			/>
			<Dropdown
				renderToggle={({ isOpen, onToggle }) => (
					<Woo.DropdownButton
						onClick={onToggle}
						isOpen={isOpen}
						labels={['Dropdown']}
					/>
				)}
				renderContent={() => <p>Dropdown content here</p>}
			/>
		</Woo.Section>

		<Woo.Section component="article">
			<Woo.SectionHeader
				title={__(
					'Pill shaped container',
					'invoicenow-wordpress-plugin'
				)}
			/>
			<Woo.Pill className={'pill'}>
				{__('Pill Shape Container', 'invoicenow-wordpress-plugin')}
			</Woo.Pill>
		</Woo.Section>

		<Woo.Section component="article">
			<Woo.SectionHeader
				title={__('Spinner', 'invoicenow-wordpress-plugin')}
			/>
			<Woo.H>I am a spinner!</Woo.H>
			<Woo.Spinner />
		</Woo.Section>

		<Woo.Section component="article">
			<Woo.SectionHeader
				title={__('Datepicker', 'invoicenow-wordpress-plugin')}
			/>
			<Woo.DatePicker
				text={__('I am a datepicker!', 'invoicenow-wordpress-plugin')}
				dateFormat={'MM/DD/YYYY'}
			/>
		</Woo.Section>
	</Fragment>
);

addFilter(
	'woocommerce_admin_pages_list',
	'invoicenow-wordpress-plugin',
	(pages) => {
		pages.push({
			container: MyExamplePage,
			path: '/invoicenow-wordpress-plugin',
			breadcrumbs: [
				__(
					'Invoicenow Wordpress Plugin',
					'invoicenow-wordpress-plugin'
				),
			],
			navArgs: {
				id: 'invoicenow_wordpress_plugin',
			},
		});

		return pages;
	}
);
