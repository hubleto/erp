import React, { useMemo, useState } from 'react';
import Translator from '@hubleto/react-ui/core/Translator';

const componentName = 'LogContent'; // must be the same as the exported const
const parentApp = 'Hubleto/App/Community/Settings';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);

/** Maximum number of search terms. */
const MAX_SEARCH_TERMS = 5;

/**
 * Classes used to highlight search terms, one for each of the MAX_SEARCH_TERMS terms.
 * Only colors already present in the compiled CSS of hubleto/assets are used.
 */
export const HIGHLIGHT_CLASSES = [
  'bg-yellow-200 text-black',
  'bg-green-200 text-black',
  'bg-blue-200 text-black',
  'bg-violet-100 text-black',
  'bg-red-200 text-black',
];

type SearchMode = 'highlight' | 'filter';

interface SearchTerm {
  text: string,
  /** Index in HIGHLIGHT_CLASSES. Kept when other terms are removed, so that colors do not change. */
  colorIndex: number,
}

export interface LogContentProps {
  content: string,
}

const escapeRegExp = (s: string): string => s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

/** LogContent: content of a log file with search terms, which are highlighted or used to filter lines. */
const LogContent = (props: LogContentProps) => {
  const [searchInput, setSearchInput] = useState<string>('');
  const [searchTerms, setSearchTerms] = useState<Array<SearchTerm>>([]);
  const [searchMode, setSearchMode] = useState<SearchMode>('highlight');

  const content = props.content ?? '';
  const searchTermsFull = searchTerms.length >= MAX_SEARCH_TERMS;

  const lines = useMemo(() => {
    const lines = content.split('\n');
    if (lines.length > 0 && lines[lines.length - 1] == '') lines.pop();
    return lines;
  }, [content]);

  const regex = useMemo(() => {
    if (searchTerms.length == 0) return null;
    // longer terms first, so that a term wins over a shorter term which it contains
    const texts = searchTerms.map((t) => t.text).sort((a, b) => b.length - a.length);
    return new RegExp(texts.map(escapeRegExp).join('|'), 'gi');
  }, [searchTerms]);

  const visibleLines = useMemo(() => {
    if (regex === null || searchMode == 'highlight') return lines;
    return lines.filter((line) => line.search(regex) >= 0);
  }, [lines, regex, searchMode]);

  const { nodes, matchCounts } = useMemo(() => {
    const text = visibleLines.join('\n');
    const matchCounts: Array<number> = searchTerms.map(() => 0);

    if (regex === null) return { nodes: [text], matchCounts };

    const lowerTexts = searchTerms.map((t) => t.text.toLowerCase());
    const nodes: Array<React.ReactNode> = [];
    let lastIndex = 0;
    let match: RegExpExecArray | null;

    regex.lastIndex = 0;
    while ((match = regex.exec(text)) !== null) {
      const termIndex = lowerTexts.indexOf(match[0].toLowerCase());
      const colorIndex = searchTerms[termIndex]?.colorIndex ?? 0;

      if (match.index > lastIndex) nodes.push(text.substring(lastIndex, match.index));
      nodes.push(<mark key={match.index} className={HIGHLIGHT_CLASSES[colorIndex]}>{match[0]}</mark>);
      if (termIndex >= 0) matchCounts[termIndex]++;

      lastIndex = match.index + match[0].length;
    }
    nodes.push(text.substring(lastIndex));

    return { nodes, matchCounts };
  }, [visibleLines, regex, searchTerms]);

  const addSearchTerm = () => {
    const text = searchInput.trim();
    if (text == '' || searchTermsFull) return;

    if (!searchTerms.some((t) => t.text.toLowerCase() == text.toLowerCase())) {
      const usedColors = searchTerms.map((t) => t.colorIndex);
      const colorIndex = HIGHLIGHT_CLASSES.findIndex((c, i) => !usedColors.includes(i));
      setSearchTerms([...searchTerms, { text: text, colorIndex: colorIndex }]);
    }

    setSearchInput('');
  };

  const removeSearchTerm = (text: string) => {
    setSearchTerms(searchTerms.filter((t) => t.text != text));
  };

  return <div className='flex flex-col gap-2'>
    <form
      className='flex flex-wrap gap-2 items-center'
      onSubmit={(e) => { e.preventDefault(); addSearchTerm(); }}
    >
      <input
        type='text'
        className='grow'
        value={searchInput}
        disabled={searchTermsFull}
        placeholder={searchTermsFull
          ? T.translate('Maximum number of search terms reached.')
          : T.translate('Search in log')
        }
        onChange={(e) => setSearchInput(e.target.value)}
      />
      <button type='submit' className='btn btn-primary' disabled={searchTermsFull}>
        <span className='icon'><i className='fas fa-magnifying-glass'></i></span>
        <span className='text'>{T.translate('Search')}</span>
      </button>
      <select value={searchMode} onChange={(e) => setSearchMode(e.target.value as SearchMode)}>
        <option value='highlight'>{T.translate('Highlight searches, keep all lines visible')}</option>
        <option value='filter'>{T.translate('Show only matching lines')}</option>
      </select>
    </form>

    {searchTerms.length > 0 ? <div className='flex flex-wrap gap-2 items-center'>
      {searchTerms.map((term, index) => <span
        key={term.text}
        className={'inline-flex gap-2 items-center px-2 py-1 rounded ' + HIGHLIGHT_CLASSES[term.colorIndex]}
      >
        <span>{term.text} ({matchCounts[index]})</span>
        <button type='button' title={T.translate('Remove')} onClick={() => removeSearchTerm(term.text)}>
          <i className='fas fa-xmark'></i>
        </button>
      </span>)}
      <button type='button' className='btn btn-transparent btn-small' onClick={() => setSearchTerms([])}>
        <span className='text'>{T.translate('Clear all')}</span>
      </button>
    </div> : null}

    <div className='text-sm opacity-70'>
      {regex !== null && searchMode == 'filter'
        ? T.translate('Matching lines') + ': ' + visibleLines.length + ' / ' + lines.length
        : T.translate('Lines') + ': ' + lines.length
      }
    </div>

    {lines.length == 0
      ? <div>{T.translate('The log is empty.')}</div>
      : <pre className='w-full overflow-auto'>{nodes}</pre>
    }
  </div>;
}

export default LogContent;
