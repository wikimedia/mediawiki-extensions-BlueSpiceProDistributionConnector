<?php

namespace BlueSpice\ProDistributionConnector\WikiRAG;

use MediaWiki\Extension\WikiRAG\ChangeObserver\HookObserver;
use MediaWiki\HookContainer\HookContainer;
use MediaWiki\Message\Message;
use MediaWiki\Storage\Hook\PageSaveCompleteHook;

class TerminologyChangeObserver extends HookObserver implements PageSaveCompleteHook {

	/** @var string|null */
	private ?string $lingoPage = null;

	/**
	 * Change observers are created on every request (`WikiRAG\InitializeChangeObservers`),
	 * so the constructor must stay cheap: the terminology page name is only resolved on save.
	 *
	 * @param HookContainer $hookContainer
	 */
	public function __construct(
		HookContainer $hookContainer
	) {
		parent::__construct( $hookContainer );
		$hookContainer->register( 'PageSaveComplete', [ $this, 'onPageSaveComplete' ] );
	}

	/**
	 * @inheritDoc
	 */
	public function onPageSaveComplete( $wikiPage, $user, $summary, $flags, $revisionRecord, $editResult ) {
		$lingoPage = $this->getLingoPage();
		if ( $lingoPage && $wikiPage->getTitle()->getPrefixedDBkey() === $lingoPage ) {
			$this->scheduler?->scheduleContextProvider( 'terminology' );
		}
	}

	/**
	 * @return string
	 */
	protected function getLingoPage(): string {
		if ( $this->lingoPage === null ) {
			// Unfortunately, Lingo offers no method to get the page name
			$lingoPage = ( $GLOBALS['wgexLingoPage'] ?? '' ) ?:
				Message::newFromKey( 'lingo-terminologypagename' )->inContentLanguage()->text();
			$this->lingoPage = str_replace( ' ', '_', trim( $lingoPage ) );
		}
		return $this->lingoPage;
	}
}
