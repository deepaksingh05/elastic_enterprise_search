import React from "react";
import AddIcon from "./components/AddIcon";
import RenderDate from "./components/RenderDate";
import RenderDescription from "./components/RenderDescription";
import RenderImage from "./components/RenderImage";
import RenderTitle from "./components/RenderTitle";
import { WithSearch } from "@elastic/react-search-ui";
import { ClickStore } from "./ClickStore";

const ResultItem = ({ result, searchTerm }) => {
  return (
    <li className={`sui-result searchDiv sui-${result.type.raw} ${(result.hasOwnProperty('field_is_event_online') && result.field_is_event_online.raw) ? 'sui-event-online' : 'off'}`

    }>
      <div className="card-list card-list--teaser card-list--teaser-search adipoli">
        <AddIcon result={result} />
        <div className="sui-result__header" onClick={() => ClickStore(result.id.raw, searchTerm)}>
          <a href={result.path.raw}>
            <RenderTitle result={result} />
          </a>
        </div>
        <div className="sui-result__body">
          <ul className="sui-result__details">
            <li>
              <span className="sui-result__value" >
                <RenderImage result={result} />
                <RenderDescription result={result} />
              </span>
            </li>
            <li>
              <RenderDate result={result} />
            </li>
          </ul>
        </div>
      </div>
    </li>
  )
};

export default (props) => {

  return (<WithSearch mapContextToProps={({ searchTerm }) => ({ searchTerm })}>
    {({ searchTerm }) => {
      return (
        <ResultItem {...props} searchTerm={searchTerm} />
      )
    }}
  </WithSearch >
  );
}
